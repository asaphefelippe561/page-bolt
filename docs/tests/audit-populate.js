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
  disclosure:'AI:disclosure', faq:[{question:'q',answer:'a'}]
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
process.exit(totalFail ? 1 : 0);
