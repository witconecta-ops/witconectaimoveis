// Menu mobile
document.querySelectorAll('.menu-botao').forEach(function (b) {
  b.addEventListener('click', function () {
    var m = document.getElementById('menu'); var aberto = m.classList.toggle('aberto');
    b.setAttribute('aria-expanded', aberto);
  });
});
// Filtros no celular
document.querySelectorAll('.filtros-abrir').forEach(function (b) {
  b.addEventListener('click', function () { var a = b.closest('.filtros').classList.toggle('aberto'); b.setAttribute('aria-expanded', a); });
});
// Campos de valor: formata com pontos de milhar enquanto digita
document.querySelectorAll('input[name=preco_min],input[name=preco_max]').forEach(function (i) {
  i.addEventListener('input', function () {
    var d = i.value.replace(/\D/g, ''); i.value = d ? Number(d).toLocaleString('pt-BR') : '';
  });
});
// Copiar link
document.querySelectorAll('[data-copiar]').forEach(function (b) {
  b.addEventListener('click', function () {
    navigator.clipboard.writeText(b.dataset.copiar).then(function () { var t = b.textContent; b.textContent = 'Link copiado!'; setTimeout(function () { b.textContent = t; }, 1800); });
  });
});
// Galeria em tela cheia
(function () {
  var dados = document.getElementById('fotos-json'), lb = document.querySelector('.lightbox');
  if (!dados || !lb) return;
  var fotos = JSON.parse(dados.textContent), atual = 0, img = lb.querySelector('img'), cap = lb.querySelector('figcaption');
  function mostrar(n) { atual = (n + fotos.length) % fotos.length; img.src = fotos[atual].src; img.alt = fotos[atual].alt; cap.textContent = (atual + 1) + ' / ' + fotos.length; }
  function abrir(n) { mostrar(n); lb.hidden = false; document.body.style.overflow = 'hidden'; lb.querySelector('.lb-fechar').focus(); }
  function fechar() { lb.hidden = true; document.body.style.overflow = ''; }
  document.querySelectorAll('[data-galeria] a').forEach(function (a) {
    a.addEventListener('click', function (ev) { ev.preventDefault(); abrir(+a.dataset.indice); });
  });
  lb.querySelector('.lb-fechar').onclick = fechar;
  lb.querySelector('.lb-ant').onclick = function () { mostrar(atual - 1); };
  lb.querySelector('.lb-prox').onclick = function () { mostrar(atual + 1); };
  lb.addEventListener('click', function (ev) { if (ev.target === lb) fechar(); });
  document.addEventListener('keydown', function (ev) {
    if (lb.hidden) return;
    if (ev.key === 'Escape') fechar(); if (ev.key === 'ArrowLeft') mostrar(atual - 1); if (ev.key === 'ArrowRight') mostrar(atual + 1);
  });
  var x0 = null;
  lb.addEventListener('touchstart', function (ev) { x0 = ev.touches[0].clientX; }, { passive: true });
  lb.addEventListener('touchend', function (ev) { if (x0 === null) return; var dx = ev.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) mostrar(atual + (dx < 0 ? 1 : -1)); x0 = null; });
})();

// Formulários: montam a mensagem e abrem o WhatsApp
document.querySelectorAll('form[data-whats]').forEach(function (f) {
  f.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var linhas = [f.dataset.whats];
    new FormData(f).forEach(function (v, k) { v = String(v).trim(); if (v) linhas.push(k === 'Mensagem' ? '\n' + v : k + ': ' + v); });
    window.open('https://wa.me/' + f.dataset.numero + '?text=' + encodeURIComponent(linhas.join('\n')), '_blank', 'noopener');
  });
});

// Busca: filtra, ordena e pagina os imóveis no navegador
(function () {
  var sec = document.querySelector('[data-busca]');
  if (!sec) return;
  var grade = sec.querySelector('[data-grade]'), vazio = sec.querySelector('[data-vazio]'), mais = sec.querySelector('[data-mais]');
  var cards = grade ? Array.prototype.slice.call(grade.children) : [];
  var porPagina = +sec.dataset.porPagina || 12, mostrando = porPagina;
  var p = new URLSearchParams(location.search), form = sec.querySelector('.filtros-form'), ordem = sec.querySelector('[data-ordem]');
  function num(v) { return Number(String(v || '').replace(/\D/g, '')) || 0; }
  // preenche o formulário com o que veio na URL
  p.forEach(function (v, k) {
    form.querySelectorAll('[name="' + k + '"]').forEach(function (c) {
      if (c.type === 'checkbox') { if (c.value === v) c.checked = true; }
      else if (c.tagName === 'SELECT' || c.type !== 'hidden') c.value = (k === 'preco_min' || k === 'preco_max') && num(v) ? num(v).toLocaleString('pt-BR') : v;
    });
  });
  ordem.value = p.get('ordem') || 'recentes';
  var q = (p.get('q') || '').trim().toLowerCase(), carac = p.getAll('carac[]');
  var lista = cards.filter(function (c) {
    var d = c.dataset;
    if (p.get('finalidade') && d.fin !== p.get('finalidade')) return false;
    if (p.get('tipo') && d.tipo !== p.get('tipo')) return false;
    if (p.get('bairro') && d.bairro !== p.get('bairro')) return false;
    if (num(p.get('quartos')) && +d.quartos < num(p.get('quartos'))) return false;
    if (num(p.get('vagas')) && +d.vagas < num(p.get('vagas'))) return false;
    if (num(p.get('preco_min')) && +d.preco < num(p.get('preco_min'))) return false;
    if (num(p.get('preco_max')) && +d.preco > num(p.get('preco_max'))) return false;
    var cs = d.carac ? d.carac.split('|') : [];
    for (var i = 0; i < carac.length; i++) if (cs.indexOf(carac[i]) < 0) return false;
    if (q && d.texto.indexOf(q) < 0) return false;
    return true;
  });
  function ordenar() {
    var o = ordem.value;
    lista.sort(function (a, b) {
      if (o === 'menor') return a.dataset.preco - b.dataset.preco;
      if (o === 'maior') return b.dataset.preco - a.dataset.preco;
      if (o === 'area') return b.dataset.area - a.dataset.area;
      return (b.dataset.destaque - a.dataset.destaque) || (b.dataset.data > a.dataset.data ? 1 : b.dataset.data < a.dataset.data ? -1 : 0);
    });
  }
  function mostrar() {
    cards.forEach(function (c) { c.hidden = true; });
    lista.forEach(function (c, i) { grade.appendChild(c); c.hidden = i >= mostrando; });
    sec.querySelector('[data-total]').textContent = lista.length;
    sec.querySelector('[data-total-rotulo]').textContent = lista.length === 1 ? 'imóvel encontrado' : 'imóveis encontrados';
    vazio.hidden = lista.length > 0;
    mais.hidden = lista.length <= mostrando;
  }
  ordem.addEventListener('change', function () { ordenar(); mostrando = porPagina; mostrar(); });
  mais.addEventListener('click', function () { mostrando += porPagina; mostrar(); });
  ordenar(); mostrar();
})();
