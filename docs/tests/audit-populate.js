// Auditoria de cobertura do populate. Como rodar:
//   php docs/tests/dump-defaults.php > docs/tests/defaults.json
//   node docs/tests/audit-populate.js
// Sai com código 1 se algum campo da tela ficar sem ser preenchido.
// Auditoria: para cada template, monta os campos REAIS do wizard (rodando os
// builders) e verifica se populateContentFields() consegue preencher todos.
const path = require('path');
const ROOT = path.resolve(__dirname, '../..');
const defaults = require(path.join(__dirname, 'defaults.json'));

const esc = s => String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/"/g,'&quot;');
global.window = global;
global.document = {
  createElement: () => { const n = { children:[], innerHTML:'',
    appendChild(t){ n.innerHTML += esc(t); } }; return n; },
  createTextNode: v => v
};
global.pagebolt = { template_defaults: defaults };

// ---------- fase 1: gerar o HTML dos campos ----------
let fields = new Map();          // chave -> {val}
let repeatAppends = {};          // seletor -> nº de itens acrescentados

function makeJQ() {
  function $(sel) {
    let hit = null;
    let m = /\[data-section="([^"]+)"\]\[data-key="([^"]+)"\]/.exec(sel);
    if (m) hit = fields.get('ds:' + m[1] + '|' + m[2]);
    else { m = /\[name="([^"]+)"\]/.exec(sel); if (m) hit = fields.get('nm:' + m[1]); }

    const isRepeat = /\.pagebolt-repeat-list|\.pagebolt-benefits-list/.test(sel);
    const list = hit ? [hit] : [];
    const api = {
      length: isRepeat ? 1 : list.length,
      val(v){ if (v!==undefined) list.forEach(f=>f.val=String(v)); return list[0]?list[0].val:''; },
      not(){ return api; }, find(){ return api; }, closest(){ return api; },
      empty(){ if(isRepeat) repeatAppends[sel]=0; return api; },
      append(html){ if(isRepeat){ repeatAppends[sel]=(repeatAppends[sel]||0)+1;
                    // repeatables trazem o valor embutido no HTML: registra
                    (String(html).match(/value="([^"]*)"/g)||[]).forEach(()=>{}); } return api; },
      prop(){ return api; }, toggleClass(){ return api; }, html(){ return api; },
      show(){ return api; }, each(){ return api; },
      text(v){ return { html: () => esc(v) }; }
    };
    return api;
  }
  $.each = (o,f) => { if(Array.isArray(o)) o.forEach((v,i)=>f(i,v)); else Object.keys(o||{}).forEach(k=>f(k,o[k])); };
  $.extend = Object.assign;
  return $;
}
global.$ = global.jQuery = makeJQ();
global.PageBoltAdmin = { selectedTemplate:'', _loadedContent:null, _contentFromAi:false };
require(path.join(ROOT, 'admin/js/pagebolt-form-builder.js'));

// conteúdo sintético: preenche toda chave dos defaults (e do review, à mão)
function fill(v, path) {
  if (Array.isArray(v)) return v.map((x,i)=>fill(x, path+'['+i+']'));
  if (v && typeof v === 'object') { const o={}; for(const k in v) o[k]=fill(v[k], path+'.'+k); return o; }
  if (typeof v === 'number') return 42;
  return 'AI:' + path;
}

const reviewContent = {
  headline:'AI:headline', intro:'AI:intro', methodology:'AI:methodology',
  target_audience:'AI:target', benefits:['b1','b2','b3'], pros:['p1','p2'], cons:['c1'],
  comparison:'AI:comparison', price_guarantee:'AI:price', cta_text:'AI:cta',
  disclosure:'AI:disclosure', faq:[{question:'q',answer:'a'}],
  guarantee_days:42, guarantee_text:'AI:guarantee'
};

let totalFail = 0;
for (const tpl of ['simple','robust','cookie','age','review']) {
  // 1. HTML real dos campos da tela
  PageBoltAdmin.selectedTemplate = tpl;
  PageBoltAdmin._contentFromAi = false;
  const html = PageBoltAdmin.getTemplateFields(tpl);

  // 2. extrai os campos que o wizard mostra (fora dos repeatables, que têm
  //    bloco próprio no populate)
  fields = new Map();
  repeatAppends = {};

  // Repeatables são reconstruídos com .append(), não com .val(): separa os
  // wrappers para medir cada um pelo que lhe é próprio.
  const wrappers = new Set();
  const reWrap = /<div[^>]*class="[^"]*pagebolt-repeat-wrapper[^"]*"[^>]*>/g;
  let w;
  while ((w = reWrap.exec(html))) {
    const sec = /data-section="([^"]+)"/.exec(w[0]);
    const key = /data-key="([^"]+)"/.exec(w[0]);
    if (sec && key) wrappers.add(sec[1] + '|' + key[1]);
  }
  const hasBenefitList = /pagebolt-benefits-list/.test(html);

  const reDS = /data-section="([^"]+)"\s+data-key="([^"]+)"/g;
  const reNM = /name="(content_[^"]+)"/g;
  let m;
  while ((m = reDS.exec(html))) {
    if (wrappers.has(m[1] + '|' + m[2])) continue;   // medido como repeatable
    const k='ds:'+m[1]+'|'+m[2]; if(!fields.has(k)) fields.set(k,{val:''});
  }
  while ((m = reNM.exec(html))) { const k='nm:'+m[1]; if(!fields.has(k)) fields.set(k,{val:''}); }

  // 3. conteúdo que a IA devolveria
  const content = tpl === 'review' ? reviewContent : fill(defaults[tpl], tpl);
  if (content.sections_enabled) delete content.sections_enabled;

  // 4. popula
  PageBoltAdmin.populateContentFields(content);

  const vazios = [...fields.entries()].filter(([,f])=>f.val==='').map(([k])=>k.replace(/^(ds|nm):/,'').replace('|','.'));

  // cada repeatable tem de ter recebido tantos itens quanto o conteúdo trouxe
  const repFail = [];
  for (const wKey of wrappers) {
    const [sec, key] = wKey.split('|');
    const sel = `[data-section="${sec}"][data-key="${key}"] .pagebolt-repeat-list`;
    const esperado = key === '_array'
      ? (Array.isArray(content[sec]) ? content[sec].length : 0)
      : (content[sec] && Array.isArray(content[sec][key]) ? content[sec][key].length : 0);
    const obtido = repeatAppends[sel] || 0;
    if (esperado > 0 && obtido !== esperado) repFail.push(`${sec}.${key} (${obtido}/${esperado} itens)`);
  }
  if (hasBenefitList && Array.isArray(content.benefits)) {
    const obtido = repeatAppends['.pagebolt-benefits-list'] || 0;
    if (obtido !== content.benefits.length) repFail.push(`benefits (${obtido}/${content.benefits.length} itens)`);
  }

  const problemas = vazios.concat(repFail);
  const ok = problemas.length === 0;
  if (!ok) totalFail++;
  const nRep = wrappers.size + (hasBenefitList ? 1 : 0);
  console.log(`${ok?'OK   ':'FALHA'} ${tpl.padEnd(7)} ${String(fields.size-vazios.length).padStart(2)}/${String(fields.size).padStart(2)} campos` +
              ` + ${nRep} lista(s)` + (ok ? '' : `\n        FALTOU: ${problemas.join(', ')}`));
}
// ---------- v2: build → collect devolve o mesmo conteúdo ----------
//
// Os templates v2 montam o formulário a partir da spec (pagebolt-form-v2.js)
// e o populate É o build com os valores salvos. O que pode quebrar é o
// contrato com collectRobustContent(): um data-section/data-key errado faz o
// campo aparecer na tela e sumir no save. Aqui cada campo recebe um marcador,
// o HTML é lido pelas mesmas regras do collect, e o conteúdo tem de voltar
// idêntico — campo a campo, item a item.
const specs = defaults.__v2_specs || {};
global.pagebolt.v2_specs = specs;
global.$.isArray = Array.isArray;
const $extend = (deep, ...objs) => {
  if (deep !== true) return Object.assign(deep, ...objs);
  return JSON.parse(JSON.stringify(Object.assign(Array.isArray(objs[0]) ? [] : {}, ...objs.slice(1))));
};
global.$.extend = $extend;
global.PageBoltAdmin.repeatTemplates = {};
require(path.join(ROOT, 'admin/js/pagebolt-form-v2.js'));

const unesc = v => v.replace(/&quot;/g, '"').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&amp;/g, '&');
const attr = (tag, name) => { const m = new RegExp(name + '="([^"]*)"').exec(tag); return m ? unesc(m[1]) : null; };

// Lê o HTML como collectRobustContent() lê o DOM.
function collect(html) {
  const out = { sections_enabled: {} };
  const re = /<div class="pagebolt-repeat-wrapper"[^>]*>|<div class="pagebolt-repeat-item">|<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-repeat-add"|<input[^>]*>|<textarea[^>]*>([\s\S]*?)<\/textarea>|<select[^>]*>([\s\S]*?)<\/select>/g;
  let m, wrap = null, item = null;
  while ((m = re.exec(html))) {
    const tag = m[0];
    if (tag.startsWith('<div class="pagebolt-repeat-wrapper"')) {
      wrap = { section: attr(tag, 'data-section'), key: attr(tag, 'data-key'), items: [] };
      out[wrap.section] = out[wrap.section] || {};
      out[wrap.section][wrap.key] = wrap.items;
      continue;
    }
    if (tag.startsWith('<div class="pagebolt-repeat-item">')) { item = {}; wrap.items.push(item); continue; }
    if (tag.startsWith('<button')) { wrap = null; item = null; continue; }
    if (/data-toggle-section/.test(tag)) { out.sections_enabled[attr(tag, 'data-toggle-section')] = /\schecked/.test(tag); continue; }
    const key = attr(tag, 'data-key');
    if (key === null) continue;
    let val;
    if (tag.startsWith('<textarea')) val = unesc(m[1]);
    else if (tag.startsWith('<select')) { const sel = /<option value="([^"]*)" selected>/.exec(m[2]); val = sel ? unesc(sel[1]) : (/<option value="([^"]*)"/.exec(m[2]) || [])[1]; }
    else val = attr(tag, 'value') || '';
    const section = attr(tag, 'data-section');
    if (section) { out[section] = out[section] || {}; out[section][key] = val; }
    else if (item) item[key] = val;
  }
  return out;
}

// Duas passadas por template: página feita à mão (todo campo) e página vinda da
// IA (sem imagem nem link, que o backend não gera, e sem a copy de exemplo).
for (const [tpl, fromAi] of Object.keys(specs).flatMap(t => [[t, false], [t, true]])) {
  let n = 0;
  const content = { sections_enabled: {} };
  const generated = f => !fromAi || (f.type !== 'image' && f.type !== 'url');
  const fieldValue = f => f.type === 'select' ? Object.keys(f.options).pop() : 'AI' + (++n) + ' <b>&"x</b>';
  for (const section of specs[tpl]) {
    content[section.name] = {};
    // Alterna ligado/desligado para provar que o toggle também volta.
    content.sections_enabled[section.name] = n % 2 === 0;
    for (const f of section.fields.filter(generated)) {
      content[section.name][f.key] = f.type === 'repeat'
        ? [0, 1, 2].map(() => Object.fromEntries(f.fields.filter(generated).map(sub => [sub.key, fieldValue(sub)])))
        : fieldValue(f);
    }
  }

  PageBoltAdmin.selectedTemplate = tpl;
  PageBoltAdmin._contentFromAi = fromAi;
  const html = PageBoltAdmin.buildV2Fields(tpl, content);
  const back = collect(html);

  const problems = [];
  const walk = (a, b, p) => {
    if (Array.isArray(a)) {
      if (!Array.isArray(b) || a.length !== b.length) { problems.push(p + ' (lista)'); return; }
      a.forEach((x, i) => walk(x, b[i], p + '[' + i + ']'));
    } else if (a && typeof a === 'object') {
      for (const k of Object.keys(a)) walk(a[k], b ? b[k] : undefined, p ? p + '.' + k : k);
    } else if (String(a) !== String(b)) problems.push(p);
  };
  walk(content, back, '');

  // Toda linha nova (+ adicionar) tem o mesmo formato das existentes.
  for (const section of specs[tpl]) for (const f of section.fields) {
    if (f.type !== 'repeat') continue;
    const key = 'v2|' + tpl + '|' + section.name + '|' + f.key;
    const row = PageBoltAdmin.repeatTemplates[key];
    if (!row) { problems.push(section.name + '.' + f.key + ' (+ adicionar sem template)'); continue; }
    const keys = (row(0).match(/data-key="([^"]+)"/g) || []).map(s => s.slice(10, -1));
    if (keys.join() !== f.fields.map(x => x.key).join()) problems.push(section.name + '.' + f.key + ' (+ adicionar com campos diferentes)');
  }

  if (fromAi && /MemoHoney|Memohoney/.test(html)) problems.push('copy de exemplo no formulário da IA');
  const nFields = specs[tpl].reduce((t, s) => t + s.fields.length, 0);
  const ok = problems.length === 0;
  if (!ok) totalFail++;
  console.log(`${ok && !problems.length ? 'OK   ' : 'FALHA'} ${(tpl + (fromAi ? ' (IA)' : '')).padEnd(25)} ${String(nFields).padStart(3)} campos, ${n} valores ida e volta` + (ok ? '' : `\n        FALTOU: ${problems.slice(0, 20).join(', ')}`));
}

process.exit(totalFail ? 1 : 0);
