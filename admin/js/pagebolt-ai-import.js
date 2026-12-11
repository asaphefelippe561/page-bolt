/**
 * PageBolt admin — AI import module (AI-11 / AI-15).
 *
 * Drives the "Importar com IA" block on the create wizard: starts a backend
 * job, polls it, imports the chosen images and then hands the result to the
 * existing form-builder by way of `_loadedContent` — the same path the "edit
 * an existing presell" flow uses, so there is only one way fields get filled.
 *
 * AI-15: the run is also narrated. Every response carries the server-side step
 * log, which is rendered as a timeline and kept after a failure, and a phase
 * that stops moving ends the run with the phase named instead of five minutes
 * of a spinner followed by a generic timeout.
 *
 * Depends on pagebolt-core.js and pagebolt-form-builder.js.
 */
(function($) {
    'use strict';

    var PageBoltAdmin = window.PageBoltAdmin = window.PageBoltAdmin || {};

    var POLL_INTERVAL     = 3000;
    var POLL_INTERVAL_MAX = 10000;  // Backoff ceiling after a rejected poll.
    var POLL_TIMEOUT      = 600000; // Hard ceiling (10 min); the per-phase limits fire first.

    // How long a single phase may sit still before the run is declared dead.
    // The whole pipeline runs in well under three minutes when it is healthy,
    // so anything past these numbers is a job nobody is working on any more.
    // mapping is the heaviest: vision API + image downloads + scoring can take
    // a while on pages with many images or slow CDNs.
    var PHASE_STALL = {
        queued:  90000,
        extract: 120000,
        // JS-rendered pages: plain fetch retry (20s) + headless browser (30s) + processing.
        rendering: 150000,
        brief:   300000,
        mapping: 480000,
        // Phase 6: evaluate every block, rewrite the failing ones, twice at most.
        compliance: 300000
    };

    var PHASE_LABELS = {
        queued:  'Na fila do servidor…',
        extract: 'Lendo a página da oferta…',
        rendering: 'Renderizando página com JavaScript (pode demorar um pouco)…',
        brief:   'Entendendo a oferta (produto, preços, provas)…',
        mapping: 'Escrevendo a copy da sua página…',
        compliance: 'Revisando a copy contra as políticas do Google Ads…',
        done:    'Finalizando…'
    };

    // Timeline wording, per "step.status" pair from PageBolt_AI_Log.
    var STEP_LABELS = {
        'run.start':      'Importação iniciada',
        'validate.error': 'Dados inválidos',
        'fetch.ok':       'Página lida pelo seu servidor',
        'fetch.error':    'Seu servidor não conseguiu ler a página',
        'backend.ok':     'Geração aberta no servidor PageBolt',
        'backend.error':  'Servidor PageBolt recusou a geração',
        'start.error':    'Falha ao iniciar a geração',
        'poll.error':     'Falha ao consultar o andamento',
        'job.error':      'A geração terminou com erro',
        'media.ok':       'Imagens importadas',
        'media.error':    'Falha ao importar imagens',
        'compliance.ok':    'Copy revisada contra o checklist de conformidade',
        'compliance.error': 'A revisão de conformidade não terminou (a copy segue como foi gerada)',
        'client.info':    'Aguardando o servidor',
        'client.error':   'Interrompido pelo plugin'
    };

    $.extend(PageBoltAdmin, {

        aiJobId: null,
        aiRunId: null,
        // Whether a run is being watched. Kept apart from aiJobId on purpose:
        // stopping the poll used to clear the id, so a failed run's copied log
        // said "job ?" for a job that existed and was the one thing support
        // needed to look up.
        aiPolling: false,
        aiPollTimer: null,
        aiPollInterval: POLL_INTERVAL,
        aiStartedAt: 0,
        aiPhase: '',
        aiPhaseAt: 0,
        aiLog: [],
        aiClientLog: [],

        bindAiImportEvents: function() {
            $(document).on('click', '#pagebolt-ai-import-btn', function(e) {
                e.preventDefault();
                PageBoltAdmin.startAiImport();
            });

            $(document).on('click', '#pagebolt-ai-cancel-btn', function(e) {
                e.preventDefault();
                PageBoltAdmin.stopAiPolling();
                PageBoltAdmin.setAiState('idle');
                PageBoltAdmin.showToast('Importação cancelada. A geração continua no servidor.', 'error');
            });

            $(document).on('click', '#pagebolt-ai-log-toggle', function(e) {
                e.preventDefault();
                var $log = $('#pagebolt-ai-log');
                var open = !$log.is(':visible');
                $log.toggle(open);
                $(this).text(open ? 'Ocultar etapas' : 'Ver etapas');
            });

            $(document).on('click', '#pagebolt-ai-log-copy', function(e) {
                e.preventDefault();
                PageBoltAdmin.copyAiLog();
            });

            // Convenience: reuse the affiliate link when no source URL is typed.
            $(document).on('focus', '#pagebolt-ai-source-url', function() {
                if (!$(this).val()) {
                    var link = $('#pagebolt-affiliate-link').val();
                    if (link) $(this).val(link);
                }
            });

            // Import tabs: paste (primary) vs URL.
            $(document).on('click', '.pagebolt-ai-tab', function(e) {
                e.preventDefault();
                var tab = $(this).data('tab');
                $('.pagebolt-ai-tab').removeClass('is-active');
                $(this).addClass('is-active');
                $('.pagebolt-ai-tab-panel').removeClass('is-active');
                $('.pagebolt-ai-tab-panel[data-tab="' + tab + '"]').addClass('is-active');

                // Paste rarely carries useful color info — uncheck by default.
                // URL fetch extracts colors from CSS, so keep it checked there.
                $('.pagebolt-ai-part[value="colors"]').prop('checked', tab !== 'paste');
            });

            $(document).on('click', '#pagebolt-ai-paste-clear', function(e) {
                e.preventDefault();
                $('#pagebolt-ai-paste-area').empty();
                $('#pagebolt-ai-paste-status').text('');
            });

            // Update status after paste.
            $(document).on('input', '#pagebolt-ai-paste-area', function() {
                PageBoltAdmin.updatePasteStatus();
            });

            // Help modal.
            $(document).on('click', '#pagebolt-ai-help-btn', function(e) {
                e.preventDefault();
                $('#pagebolt-ai-help-modal').prop('hidden', false);
            });
            $(document).on('click', '#pagebolt-ai-help-close, .pagebolt-modal-overlay', function(e) {
                if (e.target === this) {
                    $('#pagebolt-ai-help-modal').prop('hidden', true);
                }
            });
        },

        /** Shows how much content is in the paste area. */
        updatePasteStatus: function() {
            var $area = $('#pagebolt-ai-paste-area');
            var text = ($area.text() || '').replace(/\s+/g, ' ').trim();
            var images = $area.find('img').length;
            var $status = $('#pagebolt-ai-paste-status');

            if (!text.length && !images) {
                $status.text('');
                return;
            }

            var parts = [];
            if (text.length) parts.push(text.length + ' caracteres');
            if (images) parts.push(images + (images === 1 ? ' imagem' : ' imagens'));
            $status.text(parts.join(', '));
        },

        /** Returns the cleaned HTML from the paste area, or '' if empty. */
        getPastedHtml: function() {
            var $area = $('#pagebolt-ai-paste-area');
            if (!$area.length) return '';

            // Only read the paste area when the paste tab is active.
            if (!$area.closest('.pagebolt-ai-tab-panel').hasClass('is-active')) return '';

            var html = $area.html() || '';
            // A paste area with only whitespace or <br> is empty.
            if (!html.replace(/<br\s*\/?>/gi, '').replace(/&nbsp;/gi, ' ').trim()) return '';
            return this.cleanPastedHtml(html);
        },

        /**
         * Strips the heavy parts of pasted HTML before sending it.
         *
         * A Ctrl+A copy of a large page carries data-URIs, inline styles,
         * iframes, forms, nav/footer chrome, and attributes the backend
         * never reads. Cleaning here keeps the POST within PHP limits and
         * makes the generation faster.
         *
         * Order matters: lazy-image promotion runs BEFORE data-* stripping,
         * and form/button unwrapping runs BEFORE element removal.
         */
        cleanPastedHtml: function(html) {
            // 1. Promote lazy-loaded images — must run before data-* attributes
            //    are stripped. Many pages set src to a placeholder and the real
            //    URL in data-src / data-lazy-src / data-original.
            html = html.replace(/<img\b([^>]*?)>/gi, function(match, attrs) {
                var hasSrc = /\bsrc=["'][^"']+["']/i.test(attrs) && !/\bsrc=["']data:/i.test(attrs);
                if (hasSrc) return match;

                var lazy = attrs.match(/\bdata-(?:src|lazy-src|original|lazy)=["']([^"']+)["']/i);
                if (lazy) {
                    if (/\bsrc=/i.test(attrs)) {
                        attrs = attrs.replace(/\bsrc=["'][^"']*["']/i, 'src="' + lazy[1] + '"');
                    } else {
                        attrs += ' src="' + lazy[1] + '"';
                    }
                    return '<img' + attrs + '>';
                }

                // Fallback: pick the best srcset candidate.
                var srcset = attrs.match(/\bsrcset=["']([^"']+)["']/i);
                if (srcset) {
                    var best = PageBoltAdmin.bestSrcsetUrl(srcset[1]);
                    if (best) {
                        if (/\bsrc=/i.test(attrs)) {
                            attrs = attrs.replace(/\bsrc=["'][^"']*["']/i, 'src="' + best + '"');
                        } else {
                            attrs += ' src="' + best + '"';
                        }
                        return '<img' + attrs + '>';
                    }
                }
                return match;
            });

            // 2. Remove data-URI images (base64 blobs can be MBs each).
            html = html.replace(/<img\b[^>]*\bsrc=["']data:[^"']*["'][^>]*>/gi, '');

            // 3. Unwrap forms — keep inner content (CTAs and pricing live there).
            html = html.replace(/<\/?form\b[^>]*>/gi, '');

            // 4. Convert buttons to plain text so CTA copy survives.
            html = html.replace(/<button\b[^>]*>([\s\S]*?)<\/button>/gi, function(m, inner) {
                var text = inner.replace(/<[^>]+>/g, '').trim();
                return text ? ' ' + text + ' ' : '';
            });

            // 5. Remove elements the backend never reads.
            var junk = [
                /<script\b[^>]*>[\s\S]*?<\/script>/gi,
                /<style\b[^>]*>[\s\S]*?<\/style>/gi,
                /<noscript\b[^>]*>[\s\S]*?<\/noscript>/gi,
                /<iframe\b[^>]*>[\s\S]*?<\/iframe>/gi,
                /<svg\b[^>]*>[\s\S]*?<\/svg>/gi,
                /<nav\b[^>]*>[\s\S]*?<\/nav>/gi,
                /<footer\b[^>]*>[\s\S]*?<\/footer>/gi,
                /<header\b[^>]*>[\s\S]*?<\/header>/gi,
                /<!--[\s\S]*?-->/g
            ];
            for (var i = 0; i < junk.length; i++) {
                html = html.replace(junk[i], '');
            }

            // 6. Strip heavy attributes (style, class, data-*, onclick, etc).
            html = html.replace(/\s+(style|class|data-[\w-]+|on\w+|aria-[\w-]+|role|tabindex|id|name)="[^"]*"/gi, '');
            html = html.replace(/\s+(style|class|data-[\w-]+|on\w+|aria-[\w-]+|role|tabindex|id|name)='[^']*'/gi, '');

            // 7. Collapse whitespace and remove empty block elements.
            html = html.replace(/\s{2,}/g, ' ');
            html = html.replace(/<(div|p|span|section|article)\b[^>]*>\s*<\/\1>/gi, '');

            // 8. Hard limit: 1.5 MB is generous for text + img tags.
            if (html.length > 1572864) {
                html = html.substring(0, 1572864);
            }

            return html;
        },

        /** Picks the widest URL from a srcset descriptor string. */
        bestSrcsetUrl: function(srcset) {
            var parts = srcset.split(',');
            var best = '';
            var bestW = 0;
            for (var i = 0; i < parts.length; i++) {
                var tokens = parts[i].trim().split(/\s+/);
                if (!tokens[0] || /^data:/i.test(tokens[0])) continue;
                var w = 1;
                if (tokens.length > 1) {
                    var n = parseInt(tokens[1], 10);
                    if (n > 0) w = n;
                }
                if (w > bestW) { bestW = w; best = tokens[0]; }
            }
            return best;
        },

        /** Which parts of the result the user asked for. */
        aiParts: function() {
            var parts = {};
            $('.pagebolt-ai-part').each(function() {
                parts[$(this).val()] = this.checked;
            });
            // No checkboxes on screen means "everything".
            if (!Object.keys(parts).length) return { copy: true, images: true, colors: true };
            return parts;
        },

        startAiImport: function() {
            var sourceUrl = $.trim($('#pagebolt-ai-source-url').val());
            var pastedHtml = this.getPastedHtml();

            var pasteTabActive = $('.pagebolt-ai-tab[data-tab="paste"]').hasClass('is-active');

            if (!sourceUrl && !pastedHtml) {
                if (pasteTabActive) {
                    this.showToast('Cole o conteúdo da página na área acima.', 'error');
                    $('#pagebolt-ai-paste-area').focus();
                } else {
                    this.showToast('Cole o link da oferta que você quer importar.', 'error');
                    $('#pagebolt-ai-source-url').focus();
                }
                return;
            }

            if (!this.selectedTemplate) {
                this.showToast('Escolha um template antes de importar.', 'error');
                return;
            }

            this.aiSourceUrl = sourceUrl;
            this.aiFavicon = '';
            this.aiStartedAt = Date.now();
            this.aiPollInterval = POLL_INTERVAL;
            this.aiPhase = '';
            this.aiPhaseAt = Date.now();
            this.aiLog = [];
            this.aiClientLog = [];
            this.aiJobId = null;
            this.aiRunId = null;
            this.aiPolling = true;
            this.renderAiLog();
            this.setAiFailureNotice(false);
            this.setAiState('running', pastedHtml ? 'Processando conteúdo colado…' : 'Lendo a página no seu servidor…');

            var self = this;

            var postData = {
                action: 'pagebolt_ai_start',
                nonce: pagebolt.nonce,
                source_url: sourceUrl,
                template: self.selectedTemplate,
                // Always auto: the model detects the source language and the
                // wizard just reports it back. One less thing to configure.
                language: 'auto',
                // Compliance niche the operator chose; empty = detect it.
                niche: $('#pagebolt-niche').val() || ''
            };

            if (pastedHtml) {
                postData.pasted_html = pastedHtml;
            }

            $.post(pagebolt.ajax_url, postData, function(response) {
                self.absorbAiLog(response.data);
                if (!self.aiPolling) return;

                if (!response.success) {
                    self.failAiImport(response.data && response.data.message, response.data);
                    return;
                }

                self.aiJobId = response.data.job_id;
                self.aiRunId = response.data.run_id;
                self.aiPhase = 'queued';
                self.aiPhaseAt = Date.now();
                self.updateAiQuota(response.data.quota);
                self.showAiJobId();

                // Read from the page's <link rel="icon">, not from the model.
                // It rides along with the images when the job lands.
                self.aiFavicon = response.data.favicon || '';

                // The plugin-side fetch failing is not fatal — the backend tries
                // from its own IP — but silence here is what made a half-broken
                // run look identical to a healthy one.
                if (response.data.fetch_status && response.data.fetch_status !== 'plugin_ok') {
                    self.showToast(
                        'Seu servidor não conseguiu ler a página. O PageBolt vai tentar do lado dele.',
                        'error'
                    );
                }

                self.setAiState('running', PHASE_LABELS.queued);
                self.pollAiJob();
            }).fail(function(xhr) {
                self.addClientLog('error', 'Falha de conexão ao iniciar', {
                    http: xhr && xhr.status ? xhr.status : 0
                });
                self.failAiImport('Falha de conexão ao iniciar a geração.');
            });
        },

        pollAiJob: function() {
            var self = this;

            this.aiPollTimer = setTimeout(function() {
                if (Date.now() - self.aiStartedAt > POLL_TIMEOUT) {
                    self.failAiImport('A geração demorou mais do que o esperado. Tente novamente.');
                    return;
                }

                var stalled = self.stalledPhase();
                if (stalled) {
                    // One last poll before giving up: the job may have finished
                    // while we were waiting.  If it did, use the result instead
                    // of throwing everything away.
                    self.addClientLog('error', 'Fase parada', {
                        phase: stalled.phase,
                        parada_ha_s: Math.round(stalled.idle / 1000)
                    });
                    self.salvageOrFail(stalled);
                    return;
                }

                $.post(pagebolt.ajax_url, {
                    action: 'pagebolt_ai_status',
                    nonce: pagebolt.nonce,
                    job_id: self.aiJobId
                }, function(response) {
                    // A response that lands after cancel/failure must not
                    // restart a loop nobody is watching any more.
                    if (!self.aiPolling) return;
                    self.absorbAiLog(response.data);

                    if (!response.success) {
                        // Rate limiting and transport hiccups say nothing about
                        // the job: slow down and keep watching it.
                        if (response.data && response.data.retryable) {
                            self.aiPollInterval = Math.min(self.aiPollInterval * 2, POLL_INTERVAL_MAX);
                            self.pollAiJob();
                            return;
                        }
                        self.failAiImport(response.data && response.data.message, response.data);
                        return;
                    }

                    self.aiPollInterval = POLL_INTERVAL;
                    self.updateAiQuota(response.data.quota);

                    if (response.data.status === 'done') {
                        self.applyAiResult(response.data.result);
                        return;
                    }

                    var phase = response.data.phase || response.data.status || 'queued';
                    if (phase !== self.aiPhase) {
                        self.aiPhase = phase;
                        self.aiPhaseAt = Date.now();
                    }

                    self.setAiState('running', PHASE_LABELS[phase] || PHASE_LABELS.extract);
                    self.pollAiJob();
                }).fail(function() {
                    if (!self.aiPolling) return;
                    // A single failed poll is not fatal — the job lives on the
                    // server, so keep polling until a phase stalls or we time out.
                    self.aiPollInterval = Math.min(self.aiPollInterval * 2, POLL_INTERVAL_MAX);
                    self.pollAiJob();
                });
            }, this.aiPollInterval);
        },

        /** The current phase, when it has been still for longer than allowed. */
        stalledPhase: function() {
            var phase = this.aiPhase || 'queued';
            var limit = PHASE_STALL[phase];

            if (!limit) return null;

            var idle = Date.now() - this.aiPhaseAt;

            return idle > limit ? { phase: phase, idle: idle } : null;
        },

        /**
         * One last poll before declaring the run dead. If the job finished
         * in the meantime (or moved to a later phase), use whatever arrived
         * instead of discarding a generation that already has copy and colors.
         */
        salvageOrFail: function(stalled) {
            var self = this;

            $.post(pagebolt.ajax_url, {
                action: 'pagebolt_ai_status',
                nonce: pagebolt.nonce,
                job_id: self.aiJobId
            }, function(response) {
                if (!self.aiPolling) return;
                self.absorbAiLog(response.data);

                // Job finished while we waited — use the result.
                if (response.success && response.data && response.data.status === 'done' && response.data.result) {
                    self.addClientLog('info', 'Job terminou durante a verificação final');
                    self.updateAiQuota(response.data.quota);
                    self.applyAiResult(response.data.result);
                    return;
                }

                // Phase advanced — reset the stall timer and keep polling.
                if (response.success && response.data) {
                    var phase = response.data.phase || response.data.status || '';
                    if (phase && phase !== stalled.phase) {
                        self.addClientLog('info', 'Fase avançou para ' + phase);
                        self.aiPhase = phase;
                        self.aiPhaseAt = Date.now();
                        self.setAiState('running', PHASE_LABELS[phase] || PHASE_LABELS.extract);
                        self.pollAiJob();
                        return;
                    }
                }

                // Truly stalled — give up.
                self.failAiImport(
                    'A geração parou em "' + (PHASE_LABELS[stalled.phase] || stalled.phase) +
                    '" e não avançou por ' + Math.round(stalled.idle / 1000) + 's. ' +
                    'O servidor interrompeu esse job — tente novamente.'
                );
            }).fail(function() {
                // Network failure on the salvage poll — still give up.
                self.failAiImport(
                    'A geração parou em "' + (PHASE_LABELS[stalled.phase] || stalled.phase) +
                    '" e não avançou por ' + Math.round(stalled.idle / 1000) + 's. ' +
                    'O servidor interrompeu esse job — tente novamente.'
                );
            });
        },

        stopAiPolling: function() {
            if (this.aiPollTimer) {
                clearTimeout(this.aiPollTimer);
                this.aiPollTimer = null;
            }
            this.aiPolling = false;
        },

        /**
         * Images come back as remote URLs. Sideload them first, then merge the
         * local URLs into the content — filling the wizard with links to the
         * advertiser's server would break the page as soon as they rotate it.
         */
        applyAiResult: function(result) {
            var self = this;
            this.stopAiPolling();

            if (!result || !result.content) {
                this.failAiImport('A geração terminou sem conteúdo utilizável.');
                return;
            }

            // The favicon is a slot like any other once it reaches the import:
            // the page must not hotlink the advertiser's icon either.
            var slots = $.extend({}, result.images || {});
            if (this.aiFavicon) {
                slots.favicon = this.aiFavicon;
            }

            var hasImages = this.aiParts().images && Object.keys(slots).length;

            if (!hasImages) {
                this.finishAiImport(result, {});
                return;
            }

            this.setAiState('running', 'Importando as imagens…');

            $.post(pagebolt.ajax_url, {
                action: 'pagebolt_ai_import_media',
                nonce: pagebolt.nonce,
                post_id: self.postId || 0,
                images: JSON.stringify(slots)
            }, function(response) {
                self.absorbAiLog(response.data);
                // Images are cosmetic: a failed import still yields a usable page.
                var imported = (response.success && response.data.images) ? response.data.images : {};
                self.finishAiImport(result, imported);
            }).fail(function() {
                self.addClientLog('error', 'Falha de conexão ao importar imagens');
                self.finishAiImport(result, {});
            });
        },

        finishAiImport: function(result, images) {
            var parts = this.aiParts();
            var meta = result.meta || {};
            var content = result.content || {};

            this.applyAiMeta(meta, images, parts);

            if (parts.copy) {
                this.mergeAiImages(content, images);

                // Same entry point the "edit presell" flow uses: stash the
                // content, force a rebuild, and let the form-builder populate.
                // The flag is what keeps the sample copy out: fields render
                // empty and only the generated text fills them.
                this._contentFromAi = true;
                this._loadedContent = content;
                this._contentBuilt = '';
            }

            // Phase 6: what the compliance pass changed, for the editor's
            // "origem → trocado por" list (and saved with the page). The
            // detected niche fills the field when the operator left it on default.
            if (parts.copy && result.compliance) {
                this._complianceChanges = result.compliance;
                if (result.compliance.niche && !$('#pagebolt-niche').val()) {
                    $('#pagebolt-niche').val(result.compliance.niche);
                }
                $(document).trigger('pagebolt:ai-compliance', [result.compliance]);
            }

            this.logSlotDecisions(result.diagnostics);

            this.addClientLog('info', 'Campos preenchidos no wizard', {
                total_s: Math.round((Date.now() - this.aiStartedAt) / 1000)
            });

            this.setAiFailureNotice(false);
            this.setAiState('done', 'Pronto! Revise o que foi gerado abaixo.');
            this.showToast('Página gerada com IA. Revise antes de publicar.', 'success');

            this.goToStep(parts.copy ? 3 : 2);
        },

        applyAiMeta: function(meta, images, parts) {
            parts = parts || { copy: true, images: true, colors: true };

            // The page being imported IS the offer the visitor should land on,
            // so the URL that was pasted is the affiliate link. Every CTA in
            // every template already points at that field.
            if (this.aiSourceUrl && !$.trim($('#pagebolt-affiliate-link').val())) {
                $('#pagebolt-affiliate-link').val(this.aiSourceUrl);
            }

            if (meta.product_name && !$('#pagebolt-product-name').val()) {
                $('#pagebolt-product-name').val(meta.product_name);
            }
            if (meta.brand_name && !$('#pagebolt-brand-name').val()) {
                $('#pagebolt-brand-name').val(meta.brand_name);
            }
            if (parts.copy && meta.cta_text) {
                $('#pagebolt-cta-text').val(meta.cta_text);
            }
            if (meta.slug_suggestion && !$('#pagebolt-slug').val()) {
                $('#pagebolt-slug').val(meta.slug_suggestion);
            }

            // Language is detected, never chosen: store the tag and show it.
            var lang = meta.detected_language || meta.language || '';
            if (lang) {
                $('#pagebolt-language').val(lang);
                $('#pagebolt-language-label').text(this.languageLabel(lang));
                // A detected language outranks the country fallback.
                this._languageTouched = true;
            }

            if (parts.colors) {
                this.applyAiColors(meta);
            }

            if (parts.images) {
                this.setUploadField('pagebolt-brand-logo', images.brand_logo);
                this.setUploadField('pagebolt-main-image', images.main || images.product);
                this.setUploadField('pagebolt-favicon', images.favicon);
            }
        },

        /** Colour fields, including the new background/text pair. */
        applyAiColors: function(meta) {
            var map = {
                // The wizard has one brand colour now. The backend still reports
                // both, so fall back to the old primary rather than dropping the
                // page's colour when it only detected that one.
                'pagebolt-color-button': meta.color_button || meta.color_primary,
                'pagebolt-color-background': meta.color_background,
                'pagebolt-color-text': meta.color_text,
                'pagebolt-color-button-text': meta.color_button_text
            };

            $.each(map, function(id, value) {
                if (value && /^#[0-9a-f]{6}$/i.test(value)) {
                    $('#' + id).val(value).trigger('change');
                }
            });
        },

        languageLabel: function(tag) {
            var names = {
                en: 'Inglês', es: 'Espanhol', pt: 'Português', 'pt-BR': 'Português (Brasil)',
                'pt-PT': 'Português (Portugal)', de: 'Alemão', fr: 'Francês', it: 'Italiano',
                nl: 'Holandês', pl: 'Polonês', sv: 'Sueco', da: 'Dinamarquês', no: 'Norueguês',
                fi: 'Finlandês', tr: 'Turco', ro: 'Romeno', cs: 'Tcheco', hu: 'Húngaro',
                el: 'Grego', ja: 'Japonês', zh: 'Chinês', ru: 'Russo', ar: 'Árabe'
            };
            return (names[tag] || names[String(tag).split('-')[0]] || tag) + ' (' + tag + ')';
        },

        setUploadField: function(fieldId, url) {
            if (!url) return;
            $('#' + fieldId).val(url);
            $('#' + fieldId + '-preview').html('<img src="' + url + '" alt="">');
        },

        /** Puts the sideloaded URLs where the template schema expects them. */
        mergeAiImages: function(content, images) {
            // v2: every image field falls back to the main image (step 4), so
            // only the package cards need their own shots, row by row.
            if (this.isV2 && this.isV2(this.selectedTemplate)) {
                var target = pagebolt.v2_pricing_images && pagebolt.v2_pricing_images[this.selectedTemplate];
                if (target && Array.isArray(images.pricing)) {
                    var path = target.split('.');
                    var rows = content[path[0]] && content[path[0]][path[1]];
                    if (Array.isArray(rows)) {
                        rows.forEach(function(row, i) {
                            if (images.pricing[i]) row.image = images.pricing[i];
                        });
                    }
                }
                return;
            }

            if (images.product_image) {
                content.product_image = images.product_image;
            }
            if (images.trust) {
                content.trust = content.trust || {};
                content.trust.image = images.trust;
            }
            if (images.guarantee) {
                content.guarantee = content.guarantee || {};
                content.guarantee.image = images.guarantee;
            }

            if (Array.isArray(images.pricing) && content.pricing && Array.isArray(content.pricing.options)) {
                content.pricing.options.forEach(function(option, i) {
                    if (images.pricing[i]) option.image = images.pricing[i];
                });
            }
        },

        updateAiQuota: function(quota) {
            if (!quota) return;
            var used = parseInt(quota.used, 10) || 0;
            var limit = parseInt(quota.limit, 10) || 0;
            $('#pagebolt-ai-quota').text(used + ' de ' + limit + ' gerações usadas neste mês');
        },

        failAiImport: function(message, data) {
            this.stopAiPolling();
            message = message || 'Não foi possível gerar a página.';
            // 'failed', not 'idle': the timeline stays on screen so the run can
            // be read (or copied to support) instead of vanishing with the toast.
            this.setAiState('failed', message);
            this.showToast(message, 'error');
            this.setAiFailureNotice(true, message, !(data && data.can_retry === false));
        },

        /**
         * The warning that follows the operator into the content step.
         *
         * A failed import leaves the wizard on the sample copy, and without
         * this the next screen looked exactly like a generated page — which is
         * how "the age page is not generated by AI" got reported. The notice
         * says what the fields are, until a run succeeds or a saved page loads.
         */
        setAiFailureNotice: function(show, message, canRetry) {
            var $notice = $('#pagebolt-ai-failed-notice');
            if (!$notice.length) return;

            if (!show) {
                $notice.hide();
                return;
            }

            $notice.find('.pagebolt-ai-failed-reason').text(message || '');
            $notice.find('.pagebolt-ai-failed-retry').toggle(canRetry !== false);
            $notice.show();
        },

        // --- Step log ---------------------------------------------------------

        /** Takes the server-side log out of any AJAX payload and redraws it. */
        absorbAiLog: function(data) {
            if (data && data.log && Array.isArray(data.log.entries)) {
                this.aiLog = data.log.entries;
                if (data.log.run_id) this.aiRunId = data.log.run_id;
                // The server knows the job id from the moment it is created,
                // including on the response that reports its failure.
                if (data.log.job_id) this.aiJobId = data.log.job_id;
                this.showAiJobId();
            }
            this.renderAiLog();
        },

        /** Steps only the browser can see (connection failures, stalls). */
        /**
         * Which image landed in which slot, and how convincingly.
         *
         * The backend decides this deterministically and logs the full
         * reasoning on its side; what the operator needs here is the summary,
         * in the same "Ver etapas" panel they already open when a generation
         * looks wrong. A slot that came back empty says so — that is the
         * answer to "why is there no guarantee seal on my page".
         */
        logSlotDecisions: function(diagnostics) {
            var slots = (diagnostics && diagnostics.slots) || [];
            if (!slots.length) return;

            var detail = {};

            slots.forEach(function(slot) {
                detail[slot.slot] = slot.index
                    ? '#' + slot.index + ' ' + (slot.type || '?') + ' (score ' + slot.score + ')'
                    : 'vazio';
            });

            this.addClientLog('info', 'Imagens escolhidas por slot', detail);
        },

        addClientLog: function(status, label, detail) {
            this.aiClientLog.push({
                at: Date.now() - this.aiStartedAt,
                status: status,
                label: label,
                detail: detail || {}
            });
            this.renderAiLog();
        },

        renderAiLog: function() {
            var $log = $('#pagebolt-ai-log');
            if (!$log.length) return;

            var rows = this.aiLogRows();

            $('#pagebolt-ai-log-toggle, #pagebolt-ai-log-copy').toggle(rows.length > 0);

            if (!rows.length) {
                $log.empty();
                return;
            }

            var $list = $('<ol class="pagebolt-ai-log-list"></ol>');

            rows.forEach(function(row) {
                var $item = $('<li></li>').addClass('is-' + row.status);
                $item.append($('<span class="pagebolt-ai-log-time"></span>').text('+' + (row.at / 1000).toFixed(1) + 's'));
                $item.append($('<span class="pagebolt-ai-log-label"></span>').text(row.label));
                if (row.detail) {
                    $item.append($('<span class="pagebolt-ai-log-detail"></span>').text(row.detail));
                }
                $list.append($item);
            });

            $log.empty().append($list);
        },

        /** Server entries and client entries, merged in chronological order. */
        aiLogRows: function() {
            var rows = [];

            this.aiLog.forEach(function(entry) {
                var key = entry.step + '.' + entry.status;
                var detail = $.extend({}, entry.detail);

                // A phase row already says the phase in its label; repeating it
                // in the detail line is noise on the one row read most often.
                if (entry.step === 'phase') {
                    delete detail.phase;
                    delete detail.status;
                }

                rows.push({
                    at: entry.at,
                    status: entry.status,
                    label: STEP_LABELS[key] || PageBoltAdmin.phaseRowLabel(entry) || key,
                    detail: PageBoltAdmin.formatAiDetail(detail)
                });
            });

            this.aiClientLog.forEach(function(entry) {
                rows.push({
                    at: entry.at,
                    status: entry.status,
                    label: entry.label,
                    detail: PageBoltAdmin.formatAiDetail(entry.detail)
                });
            });

            return rows.sort(function(a, b) { return a.at - b.at; });
        },

        phaseRowLabel: function(entry) {
            if (entry.step !== 'phase') return '';
            var phase = (entry.detail && entry.detail.phase) || '';
            return PHASE_LABELS[phase] || ('Fase: ' + phase);
        },

        formatAiDetail: function(detail) {
            if (!detail) return '';

            var parts = [];

            $.each(detail, function(key, value) {
                if (value === '' || value === null || value === false) return;
                parts.push(key + '=' + value);
            });

            return parts.join('  ');
        },

        showAiJobId: function() {
            if (!this.aiJobId) return;
            $('#pagebolt-ai-job-id').text('job ' + this.aiJobId).show();
        },

        /** The whole run as plain text, for a support ticket. */
        copyAiLog: function() {
            var lines = ['PageBolt AI — run ' + (this.aiRunId || '?') + ' — job ' + (this.aiJobId || '?')];

            this.aiLogRows().forEach(function(row) {
                lines.push(
                    '+' + (row.at / 1000).toFixed(1) + 's  ' + row.status.toUpperCase() + '  ' +
                    row.label + (row.detail ? '  ' + row.detail : '')
                );
            });

            var text = lines.join('\n');
            var self = this;
            var done = function() { self.showToast('Log copiado.', 'success'); };

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done, function() { self.fallbackCopy(text, done); });
            } else {
                this.fallbackCopy(text, done);
            }
        },

        fallbackCopy: function(text, done) {
            var $area = $('<textarea>').val(text).css({ position: 'fixed', opacity: 0 }).appendTo('body');
            $area[0].select();
            try { document.execCommand('copy'); done(); } catch (e) { /* nothing else to try */ }
            $area.remove();
        },

        setAiState: function(state, message) {
            var $block = $('.pagebolt-ai-import');
            var $status = $('#pagebolt-ai-status');

            $block.attr('data-state', state);
            $('#pagebolt-ai-import-btn').prop('disabled', state === 'running');
            $('#pagebolt-ai-cancel-btn').toggle(state === 'running');

            if (message) {
                $status.text(message).show();
            } else {
                $status.hide().text('');
            }
        }
    });

    $(document).ready(function() {
        if ($('.pagebolt-ai-import').length) {
            PageBoltAdmin.bindAiImportEvents();
        }
    });

})(jQuery);
