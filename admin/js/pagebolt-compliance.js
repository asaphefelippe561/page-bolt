/**
 * PageBolt admin — compliance score in the editor (step 3 of the wizard).
 *
 *   - "Avaliar conformidade" sends the page AS ON SCREEN (presellPayload) to
 *     pagebolt_compliance_evaluate. Nothing is saved.
 *   - A small score right below every title/description of a v2 template: the score, its
 *     band, the red "Alto risco de reprovação" seal. Clicking it opens the
 *     list of fail/warn rules with the quote, the explanation, the suggested
 *     rewrite, the policy link and "Aplicar sugestão".
 *   - "Aplicar sugestão" replaces the quoted span in the field and re-evaluates
 *     that block alone. The page score is then marked outdated: the rendered
 *     page changed, and only a full evaluation can say by how much.
 *   - Any edit to an evaluated field marks its badge (and the page) outdated.
 *
 * Every number shown here comes from the server's report: this file computes
 * no score. Loaded only on the create screen, only when the check is on.
 */
(function($) {
    'use strict';

    var PageBoltAdmin = window.PageBoltAdmin = window.PageBoltAdmin || {};
    var cfg = window.pageboltCompliance || {};

    var STATUS_LABEL = { fail: 'Reprova', warn: 'Alerta' };
    var SEVERITY_LABEL = { blocking: 'bloqueante', high: 'alta', medium: 'média', low: 'baixa' };
    var BAND_LABEL = { green: 'verde', yellow: 'amarelo', red: 'vermelho' };
    var ERROR_LABEL = {
        network: 'sem conexão com o servidor',
        ai_invalid_json: 'resposta inválida da IA, duas vezes',
        missing_from_answer: 'a IA não devolveu este bloco',
        missing_from_response: 'o servidor não devolveu este bloco',
        incomplete_results: 'a resposta veio incompleta',
        rules_version_mismatch: 'o servidor está em outra versão do checklist — atualize o backend',
        compliance_cap_reached: 'limite diário de avaliações atingido',
        ai_not_in_plan: 'o plano da licença não inclui IA',
        domain_not_authorized: 'domínio não ativado na licença',
        inactive: 'licença inativa',
        rate_limited: 'muitas requisições; tente em um minuto'
    };

    function esc(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function errorText(code) {
        return ERROR_LABEL[code] || code || 'erro desconhecido';
    }

    /**
     * Drops inline tags left without a partner. Replacing a quote that started
     * inside <strong>cura</strong> takes the closing tag with it and leaves
     * the opening one behind; the field would then bold the rest of the text.
     */
    function balanceTags(html) {
        var re = /<(\/?)(strong|b|em|i|u|s|small)\b[^>]*>/gi;
        var stack = [];
        var drop = [];
        var m;
        while ((m = re.exec(html)) !== null) {
            var tag = m[2].toLowerCase();
            if (!m[1]) {
                stack.push({ tag: tag, start: m.index, end: re.lastIndex });
            } else if (stack.length && stack[stack.length - 1].tag === tag) {
                stack.pop();
            } else {
                drop.push({ start: m.index, end: re.lastIndex });
            }
        }
        drop = drop.concat(stack).sort(function(a, b) { return b.start - a.start; });
        drop.forEach(function(d) {
            html = html.slice(0, d.start) + html.slice(d.end);
        });
        return html;
    }

    function fmtNumber(n) {
        return n == null ? '—' : String(Math.round(n * 10) / 10).replace('.', ',');
    }

    var C = {
        report: null,
        evaluatedTemplate: null,
        busy: false,

        // ── Field lookup ────────────────────────────────────────────────

        /** "hero.headline" or "faq.items.2.answer" → the input/textarea. */
        fieldFor: function(id) {
            var parts = String(id).split('.');
            var $root = $('#pagebolt-content-fields');
            if (parts.length === 2) {
                return $root.find('[data-section="' + parts[0] + '"][data-key="' + parts[1] + '"]').not('.pagebolt-repeat-wrapper').first();
            }
            if (parts.length === 4) {
                var $item = $root.find('.pagebolt-repeat-wrapper[data-section="' + parts[0] + '"][data-key="' + parts[1] + '"]')
                    .find('.pagebolt-repeat-list').first().children('.pagebolt-repeat-item').eq(parseInt(parts[2], 10));
                return $item.find('[data-key="' + parts[3] + '"]').first();
            }
            return $();
        },

        // ── Badges ──────────────────────────────────────────────────────

        badgeHtml: function(unit, extraClass) {
            var cls = 'pagebolt-cbadge ' + (extraClass || '');
            var text;
            if (unit.state === 'not_evaluated') {
                cls += ' band-none';
                text = 'não avaliado';
            } else if (unit.state === 'nothing_applicable' || unit.shown == null) {
                cls += ' band-none';
                text = 'sem regras aplicáveis';
            } else {
                cls += ' band-' + unit.band;
                text = unit.shown + '%';
            }
            var title = unit.capped
                ? 'Calculado ' + fmtNumber(unit.score_raw) + ', limitado a ' + unit.shown + ' por falha em regra bloqueante'
                : (unit.band ? 'Faixa ' + BAND_LABEL[unit.band] : '');
            var issues = (unit.issues || []).length;
            return '<span class="' + cls + '" title="' + esc(title) + '">' +
                '<span class="pagebolt-cbadge-score">' + esc(text) + '</span>' +
                (unit.high_risk ? '<span class="pagebolt-cbadge-seal">Alto risco de reprovação</span>' : '') +
                (issues ? '<span class="pagebolt-cbadge-count">· ' + issues + (issues === 1 ? ' problema' : ' problemas') + '</span>' : '') +
            '</span>';
        },

        issueHtml: function(issue, canApply) {
            // Only the AI writes a rewrite. The automatic checks' "fix" is an
            // instruction ("Reescreva sem X…") — applying it would paste the
            // instruction into the copy.
            var apply = canApply && issue.source === 'llm' && issue.suggested_fix && issue.evidence && issue.evidence_type !== 'absence' && issue.evidence_type !== 'markup';
            return '<div class="pagebolt-compliance-issue is-' + esc(issue.status) + '" data-rule="' + esc(issue.rule_id) + '">' +
                '<div class="pagebolt-compliance-issue-head">' +
                    '<span class="pagebolt-compliance-status">' + esc(STATUS_LABEL[issue.status] || issue.status) + '</span>' +
                    '<strong>' + esc(issue.rule_id) + '</strong>' +
                    '<span class="pagebolt-compliance-sev">' + esc(issue.policy) + ' · severidade ' + esc(SEVERITY_LABEL[issue.severity] || issue.severity) +
                        ' · ' + (issue.source === 'llm' ? 'IA' : 'checagem automática') + '</span>' +
                '</div>' +
                '<p class="pagebolt-compliance-rule">' + esc(issue.rule) + '</p>' +
                (issue.evidence ? '<blockquote>' + esc(issue.evidence) + '</blockquote>' : '') +
                (issue.explanation ? '<p>' + esc(issue.explanation) + '</p>' : '') +
                (issue.suggested_fix ? '<p class="pagebolt-compliance-fix">' + (issue.source === 'llm' ? 'Sugestão: ' : 'Como corrigir: ') + esc(issue.suggested_fix) + '</p>' : '') +
                '<div class="pagebolt-compliance-issue-actions">' +
                    (apply ? '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-capply" data-evidence="' + esc(issue.evidence) + '" data-fix="' + esc(issue.suggested_fix) + '">Aplicar sugestão</button>' : '') +
                    (issue.source_url ? '<a href="' + esc(issue.source_url) + '" target="_blank" rel="noopener">Política do Google</a>' : '') +
                '</div>' +
            '</div>';
        },

        unitPanelHtml: function(unit, canApply) {
            var html = '';
            if (unit.state === 'not_evaluated') {
                html += '<p class="pagebolt-cpanel-note">A IA não avaliou este bloco (' + esc(errorText(unit.ai_error)) + '). ' +
                    'Sem a metade da IA não há score; os problemas abaixo vêm só das checagens automáticas.</p>';
            }
            if (unit.capped) {
                html += '<p class="pagebolt-cpanel-note">Calculado ' + fmtNumber(unit.score_raw) + '; limitado a ' + unit.shown + ' porque uma regra bloqueante reprovou.</p>';
            }
            if (!(unit.issues || []).length) {
                html += '<p class="pagebolt-cpanel-note">Nenhum problema encontrado' +
                    (unit.counts ? ' nas ' + (unit.counts.pass + unit.counts.warn + unit.counts.fail) + ' regras aplicáveis' : '') + '.</p>';
            }
            (unit.issues || []).forEach(function(issue) {
                html += C.issueHtml(issue, canApply);
            });
            return html;
        },

        /** Small score + collapsed panel right below a field (operator's choice). */
        placeBlock: function(id, unit) {
            var $field = this.fieldFor(id);
            if (!$field.length) return;
            var $group = $field.closest('.pagebolt-form-group');
            $group.find('> .pagebolt-cslot').remove();

            var $slot = $('<div class="pagebolt-cslot" data-block="' + esc(id) + '" data-kind="' + esc(unit.kind || '') + '"></div>');
            $slot.append('<button type="button" class="pagebolt-cslot-toggle" aria-expanded="false">' + this.badgeHtml(unit) + '</button>');
            $slot.append('<div class="pagebolt-cpanel" hidden>' + this.unitPanelHtml(unit, true) + '</div>');
            $slot.data('value', $field.val());
            $slot.data('unit', unit);
            $field.after($slot);
        },

        /**
         * Buttons, prices, names, lists: automatic checks only (operator's
         * choice "b"). "✓" or "N problemas" — never a percentage, so it is not
         * read as the AI-backed score of the titles and descriptions.
         */
        fieldBadgeHtml: function(f) {
            var n = (f.issues || []).length;
            var cls = 'pagebolt-cbadge is-det ' + (n ? (f.worst === 'fail' ? 'band-red' : 'band-yellow') : 'band-green');
            return '<span class="' + cls + '" title="Checagem automática, sem IA. Este texto entra na nota da página.">' +
                '<span class="pagebolt-cbadge-score">' + (n ? n + (n === 1 ? ' problema' : ' problemas') : '✓') + '</span>' +
                (f.high_risk ? '<span class="pagebolt-cbadge-seal">Alto risco de reprovação</span>' : '') +
            '</span>';
        },

        placeField: function(id, f) {
            var $field = this.fieldFor(id);
            if (!$field.length) return;
            var $group = $field.closest('.pagebolt-form-group');
            $group.find('> .pagebolt-cslot').remove();

            var panel = '<p class="pagebolt-cpanel-note">Checagem automática (listas de termos), sem IA. Este texto não tem nota própria: ele entra na nota da página.</p>';
            if (!(f.issues || []).length) {
                panel += '<p class="pagebolt-cpanel-note">Nenhum problema encontrado.</p>';
            }
            (f.issues || []).forEach(function(issue) {
                panel += C.issueHtml(issue, false);
            });

            var $slot = $('<div class="pagebolt-cslot is-det" data-block="' + esc(id) + '"></div>');
            $slot.append('<button type="button" class="pagebolt-cslot-toggle" aria-expanded="false">' + this.fieldBadgeHtml(f) + '</button>');
            $slot.append('<div class="pagebolt-cpanel" hidden>' + panel + '</div>');
            $slot.data('value', $field.val());
            $slot.data('unit', f);
            $field.after($slot);
        },

        /** Re-runs the automatic checks of one short text — free, so on every change. */
        checkField: function($slot) {
            var self = this;
            var id = $slot.data('block');
            var $field = this.fieldFor(id);
            $.ajax({
                url: pagebolt.ajax_url,
                method: 'POST',
                timeout: 20000,
                data: {
                    action: 'pagebolt_compliance_check_field',
                    nonce: pagebolt.nonce,
                    text: $field.val(),
                    niche: $('#pagebolt-niche').val() || (this.report ? this.report.niche : '')
                }
            }).done(function(response) {
                if (!response.success) return;
                var f = $.extend({}, response.data.field, { label: ($slot.data('unit') || {}).label });
                if (self.report) {
                    self.report.fields = self.report.fields || {};
                    self.report.fields[id] = f;
                }
                self.placeField(id, f);
            });
        },

        clearBlocks: function() {
            $('#pagebolt-content-fields .pagebolt-cslot').remove();
        },

        renderBlocks: function() {
            var self = this;
            this.clearBlocks();
            if (!this.report || this.evaluatedTemplate !== PageBoltAdmin.selectedTemplate) return;
            $.each(this.report.blocks || {}, function(id, unit) {
                self.placeBlock(id, unit);
            });
            $.each(this.report.fields || {}, function(id, f) {
                self.placeField(id, f);
            });
            // A field edited since the report was made starts outdated.
            $('#pagebolt-content-fields .pagebolt-cslot').each(function() {
                var $slot = $(this);
                if (self.fieldFor($slot.data('block')).val() !== $slot.data('value')) {
                    self.markStale($slot);
                }
            });
        },

        // ── Page ────────────────────────────────────────────────────────

        renderPage: function(opts) {
            opts = opts || {};
            var r = this.report;
            var $badge = $('#pagebolt-compliance-page-badge');
            var $panel = $('#pagebolt-compliance-page-panel');
            if (!r) {
                $badge.attr('hidden', true).empty();
                $panel.attr('hidden', true).empty();
                return;
            }

            $badge.removeAttr('hidden').html(this.badgeHtml(r.page, 'is-page')).toggleClass('is-stale', !!opts.stale);
            if (opts.stale) {
                $badge.append('<span class="pagebolt-cbadge-stale">desatualizado — avalie de novo</span>');
            }

            var p = r.page;
            var html = '<div class="pagebolt-cpanel-summary">';
            if (p.state === 'not_evaluated') {
                html += '<p class="pagebolt-cpanel-note">Sem score da página: ' +
                    (p.pending_blocks ? p.pending_blocks + ' bloco(s) não avaliado(s)' : 'a leitura da página pela IA não voltou (' + esc(errorText(p.page_ai_error)) + ')') +
                    '. Avalie de novo; nada é preenchido no lugar do que faltou.</p>';
            } else {
                html += '<p>Regras da página: <strong>' + fmtNumber(p.score_rules) + '</strong> · Títulos, descrições e resto da página: <strong>' + fmtNumber(p.score_blocks) + '</strong> · ' +
                    'Página = 50% de cada' + (p.capped ? ' = ' + fmtNumber(p.score_raw) + ', limitado a ' + p.shown + ' por falha em regra bloqueante' : '') + '.</p>';
            }
            var u = r.usage || {};
            var c = r.cache || {};
            html += '<p class="pagebolt-cpanel-meta">Nicho: ' + esc((cfg.niches || {})[r.niche] || r.niche) +
                ' · checklist v' + esc(r.rules_version) + (r.model ? ' · modelo ' + esc(r.model) : '') +
                ' · ' + (u.input_tokens || 0) + ' tokens de entrada (' + (u.cached_tokens || 0) + ' em cache do provedor), ' + (u.output_tokens || 0) + ' de saída, ' + (u.calls || 0) + ' chamada(s)' +
                (c.blocks_cached || c.page_cached ? ' · reaproveitados sem custo: ' + (c.blocks_cached || 0) + ' bloco(s)' + (c.page_cached ? ' e a página' : '') : '') + '</p>';
            html += '</div>';

            html += '<h4>Regras da página inteira</h4>' + this.unitPanelHtml(p.rules || {}, false);
            html += '<h4>Botões, preços, nomes e o resto da página</h4>' +
                '<p class="pagebolt-cpanel-note">Textos sem badge próprio: entram no score da página.</p>' + this.unitPanelHtml(r.other || {}, false);

            $panel.html(html);
        },

        markStale: function($slot) {
            if ($slot.hasClass('is-stale')) return;
            $slot.addClass('is-stale');
            // Short texts are re-checked on their own when the field changes.
            $slot.find('.pagebolt-cbadge').append('<span class="pagebolt-cbadge-stale">' + ($slot.hasClass('is-det') ? 'editado' : 'editado — reavaliar') + '</span>');
            if (!$slot.hasClass('is-det') && !$slot.find('.pagebolt-creeval').length) {
                $slot.find('.pagebolt-cpanel').prepend('<p class="pagebolt-cpanel-note"><button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-creeval">Reavaliar este bloco</button></p>');
            }
            this.renderPage({ stale: true });
        },

        setStatus: function(text, state) {
            $('#pagebolt-compliance-status').text(text);
            $('#pagebolt-compliance-bar').attr('data-state', state || 'idle');
        },

        // ── Server ──────────────────────────────────────────────────────

        evaluate: function() {
            var self = this;
            if (this.busy) return;
            if (!PageBoltAdmin.selectedTemplate) {
                PageBoltAdmin.showToast('Escolha um template primeiro.', 'error');
                return;
            }
            var data = PageBoltAdmin.presellPayload('draft').data;
            data.action = 'pagebolt_compliance_evaluate';
            data.nonce = pagebolt.nonce;
            data.post_id = PageBoltAdmin.postId || 0;
            var template = PageBoltAdmin.selectedTemplate;

            this.busy = true;
            $('#pagebolt-compliance-run').prop('disabled', true);
            this.setStatus('Avaliando… as regras automáticas são instantâneas; a leitura da IA pode levar até um minuto.', 'busy');

            $.ajax({ url: pagebolt.ajax_url, method: 'POST', data: data, timeout: 180000 })
                .done(function(response) {
                    if (!response.success) {
                        self.setStatus(response.data && response.data.message ? response.data.message : 'Não foi possível avaliar.', 'error');
                        return;
                    }
                    self.report = response.data.report;
                    self.evaluatedTemplate = template;
                    self.renderBlocks();
                    self.renderPage();
                    self.setStatus(response.data.message, 'done');
                })
                .fail(function(xhr, status) {
                    self.setStatus(status === 'timeout' ? 'A avaliação demorou demais e foi interrompida. Tente de novo.' : 'Falha de conexão ao avaliar.', 'error');
                })
                .always(function() {
                    self.busy = false;
                    $('#pagebolt-compliance-run').prop('disabled', false);
                });
        },

        evaluateBlock: function($slot) {
            var self = this;
            var id = $slot.data('block');
            var $field = this.fieldFor(id);
            var text = $field.val();
            if (!$.trim(text)) {
                PageBoltAdmin.showToast('O campo está vazio.', 'error');
                return;
            }
            $slot.addClass('is-busy');
            $.ajax({
                url: pagebolt.ajax_url,
                method: 'POST',
                timeout: 120000,
                data: {
                    action: 'pagebolt_compliance_evaluate_block',
                    nonce: pagebolt.nonce,
                    post_id: PageBoltAdmin.postId || 0,
                    block_id: id,
                    kind: $slot.data('kind') || 'description',
                    text: text,
                    niche: $('#pagebolt-niche').val() || (this.report ? this.report.niche : ''),
                    product_name: $('#pagebolt-product-name').val(),
                    language: $('#pagebolt-language').val()
                }
            }).done(function(response) {
                if (!response.success) {
                    $slot.removeClass('is-busy');
                    PageBoltAdmin.showToast((response.data && response.data.message) || 'Não foi possível reavaliar.', 'error');
                    return;
                }
                var unit = $.extend({}, response.data.block, { label: ($slot.data('unit') || {}).label });
                if (self.report) self.report.blocks[id] = unit;
                self.placeBlock(id, unit);
                self.fieldFor(id).closest('.pagebolt-form-group').find('> .pagebolt-cslot .pagebolt-cpanel').removeAttr('hidden')
                    .siblings('.pagebolt-cslot-toggle').attr('aria-expanded', 'true');
                self.renderPage({ stale: true });
                PageBoltAdmin.showToast('Bloco reavaliado. O score da página fica desatualizado até a próxima avaliação completa.', 'success');
            }).fail(function() {
                $slot.removeClass('is-busy');
                PageBoltAdmin.showToast('Falha de conexão ao reavaliar.', 'error');
            });
        },

        /**
         * Replaces the quoted span with the suggestion. The quote was taken from
         * the field's plain text, so inline tags (<strong>…) may sit inside it
         * in the raw value: the match tolerates tags between characters.
         */
        applySuggestion: function($button) {
            var $slot = $button.closest('.pagebolt-cslot');
            var $field = this.fieldFor($slot.data('block'));
            var value = String($field.val());
            var evidence = String($button.data('evidence'));
            var fix = String($button.data('fix'));
            var next = null;

            if (value.indexOf(evidence) !== -1) {
                next = value.replace(evidence, fix);
            } else {
                var pattern = evidence.split('').map(function(ch) {
                    return /\s/.test(ch) ? '\\s+' : ch.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                }).join('(?:<[^>]+>)*');
                var re = new RegExp(pattern);
                if (re.test(value)) {
                    next = value.replace(re, fix);
                }
            }

            if (next === null) {
                PageBoltAdmin.showToast('Não encontrei o trecho no campo (ele foi editado?). Copie a sugestão e ajuste à mão.', 'error');
                return;
            }
            $field.val(balanceTags(next)).trigger('input');
            this.evaluateBlock($slot);
        },

        // ── Changes made by the generation (phase 6) ─────────────────────

        plain: function(html) {
            return $('<div>').html(String(html || '').replace(/<br\s*\/?>/gi, ' ')).text();
        },

        /** The field's own label, with the list item when it is in one. */
        labelFor: function(id) {
            var $field = this.fieldFor(id);
            if (!$field.length) return id;
            var label = $field.closest('.pagebolt-form-group').children('label').first().text();
            var $item = $field.closest('.pagebolt-repeat-item');
            if ($item.length) {
                label = $item.find('.pagebolt-repeat-item-header strong').first().text() + ' › ' + label;
                label = $item.closest('.pagebolt-repeat-wrapper').closest('.pagebolt-form-group').children('label').first().text() + ' › ' + label;
            }
            var section = $field.closest('.pagebolt-field-group').find('.pagebolt-group-header').first().clone().children().remove().end().text();
            return $.trim(section) + ' › ' + label;
        },

        ruleLinks: function(ids) {
            var rules = cfg.rules || {};
            return (ids || []).map(function(id) {
                var r = rules[id];
                return r ? '<a href="' + esc(r.url) + '" target="_blank" rel="noopener" title="' + esc(r.policy + ': ' + r.rule) + '">' + esc(id) + '</a>' : esc(id);
            }).join(', ');
        },

        /**
         * "origem: X → trocado por: Y, regra UC-003" for every block the
         * compliance pass rewrote, with Desfazer/Refazer — the operator can
         * contest a rule by putting the original back.
         */
        renderChanges: function() {
            var self = this;
            var data = PageBoltAdmin._complianceChanges;
            var $box = $('#pagebolt-compliance-changes');
            if (!data || (!(data.changes || []).length && !(data.unresolved || []).length && !data.skipped && !data.error && !data.local_error)) {
                $box.attr('hidden', true).empty();
                return;
            }

            var changes = data.changes || [];
            var html = '<h4>Trocas feitas para conformidade na geração (' + changes.length + ')</h4>';
            var niche = (cfg.niches || {})[data.niche] || data.niche;
            if (niche) {
                html += '<p class="pagebolt-cpanel-note">Nicho ' + (data.niche_source === 'operator' ? 'escolhido' : 'detectado') + ': ' + esc(niche) +
                    (data.niche_source === 'detected' && (data.niche_candidates || []).length > 1 ? ' (o mais restrito entre ' + esc(data.niche_candidates.map(function(n) { return (cfg.niches || {})[n] || n; }).join(', ')) + ')' : '') +
                    '. Discorda de uma troca? Desfaça e avalie de novo.</p>';
            }
            if (data.skipped === 'rules_version_mismatch') {
                html += '<p class="pagebolt-cpanel-note">A revisão não rodou: o servidor está em outra versão do checklist (' + esc(data.backend_rules_version) + ').</p>';
            }
            if (data.error || data.local_error) {
                html += '<p class="pagebolt-cpanel-note">A revisão não terminou (' + esc(errorText(data.error || data.local_error)) + '). O que está abaixo foi o que deu para fazer; o resto da copy segue como foi gerada.</p>';
            }

            changes.forEach(function(c, i) {
                html += '<div class="pagebolt-cchange' + (c.undone ? ' is-undone' : '') + '" data-index="' + i + '">' +
                    '<div class="pagebolt-cchange-head"><strong>' + esc(self.labelFor(c.id)) + '</strong>' +
                        '<span class="pagebolt-compliance-sev">' + (c.source === 'deterministic' ? 'checagem automática' : c.source === 'llm+deterministic' ? 'IA + checagem automática' : 'IA') +
                        (c.rounds > 1 ? ' · ' + c.rounds + ' tentativas' : '') + (c.undone ? ' · desfeita' : '') + '</span></div>' +
                    '<p class="pagebolt-cchange-diff"><span class="pagebolt-cchange-k">origem:</span> “' + esc(self.plain(c.before)) + '” → ' +
                        '<span class="pagebolt-cchange-k">trocado por:</span> “' + esc(self.plain(c.after)) + '”, ' +
                        ((c.rules || []).length > 1 ? 'regras ' : 'regra ') + self.ruleLinks(c.rules) + '</p>' +
                    '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-cchange-toggle">' + (c.undone ? 'Refazer troca' : 'Desfazer troca') + '</button>' +
                '</div>';
            });

            var unresolved = data.unresolved || [];
            if (unresolved.length) {
                html += '<h4>Ainda reprovando depois das tentativas (' + unresolved.length + ')</h4><ul class="pagebolt-cchange-left">';
                unresolved.forEach(function(u) {
                    var why = u.reason === 'time_budget' ? 'sem tempo para outra rodada' : u.reason === 'not_evaluated' ? 'reescrito, mas não reavaliado' : 'a reescrita não resolveu';
                    html += '<li><strong>' + esc(self.labelFor(u.id)) + '</strong> — ' + self.ruleLinks(u.rules) + ' (' + why + '). Use o badge do campo para ver a sugestão.</li>';
                });
                html += '</ul>';
            }

            $box.html(html).removeAttr('hidden');
        },

        toggleChange: function(index) {
            var data = PageBoltAdmin._complianceChanges;
            var c = data && data.changes ? data.changes[index] : null;
            if (!c) return;
            var $field = this.fieldFor(c.id);
            if (!$field.length) {
                PageBoltAdmin.showToast('O campo desta troca não está na tela (a seção foi removida?).', 'error');
                return;
            }
            var expected = c.undone ? c.before : c.after;
            if ($field.val() !== expected) {
                PageBoltAdmin.showToast('O campo foi editado depois da troca; ' + (c.undone ? 'refazer' : 'desfazer') + ' apagaria sua edição. Ajuste à mão.', 'error');
                return;
            }
            $field.val(c.undone ? c.after : c.before).trigger('input');
            c.undone = !c.undone;
            this.renderChanges();
        },

        // ── Wiring ──────────────────────────────────────────────────────

        bind: function() {
            var self = this;
            // Once: a second binding would run every toggle twice and undo itself.
            if (this.bound) return;
            this.bound = true;

            $('#pagebolt-compliance-run').on('click', function() {
                self.evaluate();
            });

            $('#pagebolt-compliance-page-badge').on('click', function() {
                var $panel = $('#pagebolt-compliance-page-panel');
                var open = $panel.is('[hidden]');
                $panel.attr('hidden', !open);
                $(this).attr('aria-expanded', open ? 'true' : 'false');
            });

            var $fields = $('#pagebolt-content-fields');

            $fields.on('click', '.pagebolt-cslot-toggle', function() {
                var $panel = $(this).siblings('.pagebolt-cpanel');
                var open = $panel.is('[hidden]');
                $panel.attr('hidden', !open);
                $(this).attr('aria-expanded', open ? 'true' : 'false');
            });

            $fields.on('click', '.pagebolt-capply', function() {
                self.applySuggestion($(this));
            });

            $fields.on('click', '.pagebolt-creeval', function() {
                self.evaluateBlock($(this).closest('.pagebolt-cslot'));
            });

            // Editing an evaluated field outdates its badge and the page.
            $fields.on('input change', 'input, textarea, select', function(e) {
                var $slot = $(this).closest('.pagebolt-form-group').find('> .pagebolt-cslot');
                if ($slot.length && $(this).val() !== $slot.data('value')) {
                    self.markStale($slot);
                    if (e.type === 'change' && $slot.hasClass('is-det')) {
                        self.checkField($slot);
                    }
                } else if (self.report && !$slot.length) {
                    self.renderPage({ stale: true });
                }
            });

            // Step 3 is rebuilt when the template changes or a page loads:
            // put the badges back on whatever fields exist now.
            if (window.MutationObserver && $fields.length) {
                new MutationObserver(function(mutations) {
                    var rebuilt = mutations.some(function(m) {
                        return Array.prototype.some.call(m.addedNodes, function(n) {
                            return n.nodeType === 1 && !$(n).hasClass('pagebolt-cslot');
                        });
                    });
                    if (rebuilt && self.report) self.renderBlocks();
                    // Field labels in the change list come from the fields.
                    if (rebuilt && PageBoltAdmin._complianceChanges) self.renderChanges();
                }).observe($fields[0], { childList: true });
            }

            $('#pagebolt-compliance-changes').on('click', '.pagebolt-cchange-toggle', function() {
                self.toggleChange(parseInt($(this).closest('.pagebolt-cchange').data('index'), 10));
            });

            $(document).on('pagebolt:ai-compliance', function() {
                // The fields are rebuilt on the way to step 3; labels resolve after.
                setTimeout(function() { self.renderChanges(); }, 0);
            });

            // A saved page brings its last report: shown, with edited fields
            // already marked outdated.
            $(document).on('pagebolt:presell-loaded', function(e, data) {
                setTimeout(function() { self.renderChanges(); }, 0);
                self.report = data && data.compliance_report ? data.compliance_report : null;
                self.evaluatedTemplate = self.report ? data.template : null;
                self.renderPage();
                if (self.report) {
                    var when = new Date(self.report.evaluated_at * 1000);
                    self.setStatus('Última avaliação salva: ' + when.toLocaleString('pt-BR') + '. Avalie de novo depois de editar.', 'done');
                }
            });
        }
    };

    PageBoltAdmin.compliance = C;

    $(document).ready(function() {
        if ($('#pagebolt-compliance-bar').length) {
            C.bind();
        }
    });

})(jQuery);
