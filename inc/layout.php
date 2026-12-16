<?php
/* Cabeçalho, rodapé e componentes reutilizáveis do site público. */

function topo($seo = []) {

  $titulo = $seo['titulo'] ?? cfg('seo_titulo');
  $titulo_completo = $titulo . ' | ' . cfg('nome');
  $desc = $seo['descricao'] ?? cfg('seo_descricao');
  $canon = $seo['canonical'] ?? url_absoluta(strtok($_SERVER['REQUEST_URI'] ?? '/', '?'));
  $img = $seo['imagem'] ?? url_absoluta('assets/og-padrao.jpg');
  $pagina = $seo['pagina'] ?? '';
  $robots = $seo['robots'] ?? 'index, follow';
  $org = [
    '@context' => 'https://schema.org', '@type' => 'RealEstateAgent',
    'name' => cfg('nome'), 'url' => url_absoluta(), 'telephone' => '+' . cfg('whatsapp'), 'email' => cfg('email'),
    'image' => url_absoluta('assets/og-padrao.jpg'),
    'address' => ['@type' => 'PostalAddress', 'addressLocality' => cfg('cidade'), 'addressRegion' => cfg('uf'), 'addressCountry' => 'BR', 'streetAddress' => cfg('endereco')],
    'geo' => ['@type' => 'GeoCoordinates', 'latitude' => cfg('lat'), 'longitude' => cfg('lon')],
    'areaServed' => cfg('cidade') . '-' . cfg('uf'),
    'sameAs' => ['https://www.instagram.com/' . cfg('instagram')],
  ];
  $menu = [
    'inicio' => ['', 'Início'], 'venda' => ['imoveis/venda/', 'Comprar'], 'aluguel' => ['imoveis/aluguel/', 'Alugar'],
    'anuncie' => ['anuncie-seu-imovel/', 'Anuncie seu imóvel'], 'consorcio' => ['consorcio/', 'Consórcio'],
    'sobre' => ['sobre/', 'Sobre'], 'contato' => ['contato/', 'Contato'],
  ];
  ?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo_completo) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="robots" content="<?= e($robots) ?>">
<link rel="canonical" href="<?= e($canon) ?>">
<meta property="og:type" content="<?= e($seo['og_tipo'] ?? 'website') ?>">
<meta property="og:locale" content="pt_BR">
<meta property="og:site_name" content="<?= e(cfg('nome')) ?>">
<meta property="og:title" content="<?= e($titulo) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e($canon) ?>">
<meta property="og:image" content="<?= e($img) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="geo.region" content="BR-<?= e(cfg('uf')) ?>"><meta name="geo.placename" content="<?= e(cfg('cidade')) ?>">
<meta name="geo.position" content="<?= e(cfg('lat') . ';' . cfg('lon')) ?>">
<link rel="icon" href="<?= e(url('assets/favicon.svg')) ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/site.css')) ?>?v=<?= e(defined('VERSAO') ? VERSAO : '1') ?>">
<script type="application/ld+json"><?= json_encode($org, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php foreach (($seo['jsonld'] ?? []) as $j): ?><script type="application/ld+json"><?= json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php endforeach; ?>
</head>
<body>
<a class="pular" href="#conteudo">Ir para o conteúdo</a>
<div class="barra-topo"><div class="wrap">
  <span><?= e(cfg('creci')) ?> · <?= e(cfg('cidade') . '-' . cfg('uf')) ?></span>
  <span class="so-desk"><a href="<?= e(whatsapp_link('Olá! Vim pelo site.')) ?>" target="_blank" rel="noopener"><?= e(cfg('telefone')) ?></a> · <a href="mailto:<?= e(cfg('email')) ?>"><?= e(cfg('email')) ?></a></span>
</div></div>
<header class="cabecalho"><div class="wrap">
  <a class="marca" href="<?= e(url()) ?>" aria-label="<?= e(cfg('nome')) ?> - início">
    <span class="marca-simbolo" aria-hidden="true"><svg viewBox="0 0 40 40"><path d="M6 19 L20 7 L34 19" /><path d="M10 16 V33 H30 V16" /><path d="M17 33 V24 H23 V33" /></svg></span>
    <span class="marca-texto"><b><?= e(cfg('nome')) ?></b><small>Imóveis em <?= e(cfg('cidade')) ?></small></span>
  </a>
  <button class="menu-botao" aria-label="Abrir menu" aria-expanded="false" aria-controls="menu"><span></span><span></span><span></span></button>
  <nav id="menu" class="menu" aria-label="Principal">
    <?php foreach ($menu as $k => $m): ?><a href="<?= e(url($m[0])) ?>"<?= $pagina === $k ? ' aria-current="page"' : '' ?>><?= e($m[1]) ?></a><?php endforeach; ?>
    <a class="botao botao-ouro menu-cta" href="<?= e(whatsapp_link('Olá! Vim pelo site e quero falar com um corretor.')) ?>" target="_blank" rel="noopener">Falar no WhatsApp</a>
  </nav>
</div></header>
<main id="conteudo">
<?php
}

function rodape() {
  $tipos = [];
  foreach (imoveis_ativos() as $i) $tipos[$i['finalidade'] . '|' . $i['tipo']] = true;
  ?>
</main>
<footer class="rodape"><div class="wrap rodape-grade">
  <div>
    <p class="rodape-marca"><?= e(cfg('nome')) ?></p>
    <p><?= e(cfg('slogan')) ?>.</p>
    <p><?= e(cfg('corretor')) ?> · <?= e(cfg('creci')) ?><br><?= e(cfg('endereco')) ?></p>
  </div>
  <div>
    <p class="rodape-titulo">Imóveis</p>
    <a href="<?= e(url('imoveis/venda/')) ?>">Imóveis à venda em <?= e(cfg('cidade')) ?></a>
    <a href="<?= e(url('imoveis/aluguel/')) ?>">Imóveis para alugar em <?= e(cfg('cidade')) ?></a>
    <?php foreach (array_slice(array_keys($tipos), 0, 6) as $t): list($fin, $tipo) = explode('|', $t, 2); ?>
      <a href="<?= e(url('imoveis/' . $fin . '/' . slugify($tipo) . '/')) ?>"><?= e($tipo) ?> <?= $fin === 'aluguel' ? 'para alugar' : 'à venda' ?></a>
    <?php endforeach; ?>
  </div>
  <div>
    <p class="rodape-titulo">Bairros</p>
    <?php foreach (array_slice(array_keys(bairros_em_uso()), 0, 8) as $b): ?>
      <a href="<?= e(url('bairro/' . slugify($b) . '/')) ?>">Imóveis <?= e(no_bairro($b)) ?></a>
    <?php endforeach; ?>
    <a href="<?= e(url('anuncie-seu-imovel/')) ?>">Anuncie seu imóvel</a>
  </div>
  <div>
    <p class="rodape-titulo">Contato</p>
    <a href="<?= e(whatsapp_link('Olá! Vim pelo site.')) ?>" target="_blank" rel="noopener">WhatsApp <?= e(cfg('telefone')) ?></a>
    <a href="mailto:<?= e(cfg('email')) ?>"><?= e(cfg('email')) ?></a>
    <a href="https://www.instagram.com/<?= e(cfg('instagram')) ?>" target="_blank" rel="noopener">Instagram @<?= e(cfg('instagram')) ?></a>
  </div>
</div>
<div class="wrap rodape-base">© <?= date('Y') ?> <?= e(cfg('nome')) ?> · <?= e(cfg('creci')) ?> · Todos os direitos reservados.</div>
</footer>
<a class="whats-flutuante" href="<?= e(whatsapp_link('Olá! Vim pelo site.')) ?>" target="_blank" rel="noopener" aria-label="Conversar no WhatsApp">
  <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3zm0 23.6a10.6 10.6 0 0 1-5.4-1.5l-.4-.2-3.9 1 1-3.8-.2-.4A10.6 10.6 0 1 1 16 26.6zm5.8-7.9c-.3-.2-1.9-.9-2.2-1s-.5-.2-.7.2-.8 1-1 1.2-.4.2-.7 0a8.7 8.7 0 0 1-4.3-3.8c-.3-.6.3-.5 1-1.7.1-.2 0-.4 0-.5l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.6 3.6 0 0 0-1.1 2.7 6.3 6.3 0 0 0 1.3 3.3 14.4 14.4 0 0 0 5.5 4.9c2 .9 2.9 1 3.9.8a3.3 3.3 0 0 0 2.2-1.5 2.7 2.7 0 0 0 .2-1.5c-.1-.2-.3-.3-.7-.5z"/></svg>
</a>
<script src="<?= e(url('assets/site.js')) ?>?v=<?= e(defined('VERSAO') ? VERSAO : '1') ?>" defer></script>
</body>
</html>
<?php
}

function card_imovel($i) {
  $c = capa($i);
  $area = area_principal($i);
  $preco = $i['mostrar_preco'] ? moeda_curta($i['preco']) : 'Consulte';
  $selo = $i['status'] === 'vendido' ? 'Vendido' : ($i['status'] === 'alugado' ? 'Alugado' : rotulo_finalidade($i['finalidade']));
  ?>
  <article class="card" data-fin="<?= e($i['finalidade']) ?>" data-tipo="<?= e(slugify($i['tipo'])) ?>" data-bairro="<?= e(slugify($i['bairro'])) ?>"
    data-quartos="<?= (int)$i['quartos'] ?>" data-vagas="<?= (int)$i['vagas'] ?>" data-preco="<?= (float)$i['preco'] ?>" data-area="<?= (float)area_principal($i) ?>"
    data-data="<?= e($i['criado']) ?>" data-destaque="<?= !empty($i['destaque']) ? 1 : 0 ?>" data-carac="<?= e(implode('|', $i['caracteristicas'])) ?>"
    data-texto="<?= e(mb_strtolower(implode(' ', [$i['codigo'], titulo_imovel($i), $i['tipo'], $i['bairro'], $i['condominio'], $i['cidade'], resumo($i['descricao'], 400)]))) ?>">
    <a class="card-foto" href="<?= e(url_imovel($i)) ?>">
      <?php if ($c): ?><img src="<?= e(url_foto($i, $c, true)) ?>" alt="<?= e(alt_foto($i, 1)) ?>" loading="lazy" width="640" height="480">
      <?php else: ?><span class="sem-foto">Fotos em breve</span><?php endif; ?>
      <span class="selo<?= in_array($i['status'], ['vendido', 'alugado'], true) ? ' selo-fechado' : '' ?>"><?= e($selo) ?></span>
      <?php if (!empty($i['destaque'])): ?><span class="selo selo-destaque">Destaque</span><?php endif; ?>
    </a>
    <div class="card-corpo">
      <p class="card-tipo"><?= e($i['tipo']) ?> · <?= e($i['bairro'] ?: $i['cidade']) ?></p>
      <h3 class="card-titulo"><a href="<?= e(url_imovel($i)) ?>"><?= e(titulo_imovel($i)) ?></a></h3>
      <ul class="card-specs">
        <?php if ($area > 0): ?><li><?= e(rtrim(rtrim(number_format((float)$area, 2, ',', '.'), '0'), ',')) ?> m²</li><?php endif; ?>
        <?php if ($i['quartos'] > 0): ?><li><?= (int)$i['quartos'] ?> <?= plural($i['quartos'], 'quarto', 'quartos') ?></li><?php endif; ?>
        <?php if ($i['suites'] > 0): ?><li><?= (int)$i['suites'] ?> <?= plural($i['suites'], 'suíte', 'suítes') ?></li><?php endif; ?>
        <?php if ($i['vagas'] > 0): ?><li><?= (int)$i['vagas'] ?> <?= plural($i['vagas'], 'vaga', 'vagas') ?></li><?php endif; ?>
      </ul>
      <div class="card-rodape">
        <span class="card-preco"><?= e($preco) ?><?= $i['finalidade'] === 'aluguel' && $preco !== 'Consulte' ? '<small>/mês</small>' : '' ?></span>
        <span class="card-cod"><?= e($i['codigo']) ?></span>
      </div>
    </div>
  </article>
  <?php
}

function grade_imoveis($lista) {
  if (!$lista) { echo '<p class="vazio">Nenhum imóvel encontrado com esses filtros. <a href="' . e(whatsapp_link('Olá! Procuro um imóvel e não encontrei no site. Pode me ajudar?')) . '" target="_blank" rel="noopener">Me conte o que você procura</a> que eu busco para você.</p>'; return; }
  echo '<div class="grade">';
  foreach ($lista as $i) card_imovel($i);
  echo '</div>';
}

function formulario_busca($f = [], $classe = '') {
  ?>
  <form class="busca <?= e($classe) ?>" action="<?= e(url('imoveis/')) ?>" method="get" role="search">
    <div class="busca-abas" role="radiogroup" aria-label="Finalidade">
      <label><input type="radio" name="finalidade" value="venda" <?= ($f['finalidade'] ?? 'venda') === 'venda' ? 'checked' : '' ?>><span>Comprar</span></label>
      <label><input type="radio" name="finalidade" value="aluguel" <?= ($f['finalidade'] ?? '') === 'aluguel' ? 'checked' : '' ?>><span>Alugar</span></label>
    </div>
    <div class="busca-campos">
      <label><span>Tipo</span><select name="tipo"><option value="">Todos</option>
        <?php foreach (cfg('tipos') as $t): ?><option value="<?= e(slugify($t)) ?>" <?= ($f['tipo'] ?? '') === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
      <label><span>Bairro</span><select name="bairro"><option value="">Todos</option>
        <?php foreach (array_keys(bairros_em_uso()) as $b): ?><option value="<?= e(slugify($b)) ?>" <?= ($f['bairro'] ?? '') === $b ? 'selected' : '' ?>><?= e($b) ?></option><?php endforeach; ?></select></label>
      <label><span>Quartos</span><select name="quartos"><option value="">Qualquer</option>
        <?php for ($q = 1; $q <= 4; $q++): ?><option value="<?= $q ?>" <?= (int)($f['quartos'] ?? 0) === $q ? 'selected' : '' ?>><?= $q ?>+</option><?php endfor; ?></select></label>
      <label><span>Valor até</span><input name="preco_max" inputmode="numeric" placeholder="R$ sem limite" value="<?= !empty($f['preco_max']) ? e(number_format((float)$f['preco_max'], 0, ',', '.')) : '' ?>"></label>
      <button class="botao botao-ouro" type="submit">Buscar imóveis</button>
    </div>
  </form>
  <?php
}

function migalhas($itens) {
  $json = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => []];
  echo '<nav class="migalhas" aria-label="Você está em"><div class="wrap">';
  $n = 1;
  foreach ($itens as $rotulo => $link) {
    if ($link !== null) { echo '<a href="' . e(url($link)) . '">' . e($rotulo) . '</a><span aria-hidden="true">›</span>'; }
    else echo '<span aria-current="page">' . e($rotulo) . '</span>';
    $json['itemListElement'][] = ['@type' => 'ListItem', 'position' => $n++, 'name' => $rotulo] + ($link !== null ? ['item' => url_absoluta($link)] : []);
  }
  echo '</div></nav>';
  echo '<script type="application/ld+json">' . json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
}

/* Formulário que monta a mensagem e abre o WhatsApp (o site é estático, não há servidor para receber e-mails). */
function form_whats($assunto, $extra = '', $msg = '', $classe = 'form-largo') {
  ?>
  <form class="form-contato <?= e($classe) ?>" id="contato" data-whats="<?= e($assunto) ?>" data-numero="<?= e(preg_replace('/\D/', '', cfg('whatsapp'))) ?>">
    <label><span>Seu nome</span><input name="Nome" required maxlength="80" autocomplete="name"></label>
    <?= $extra ?>
    <label><span>Mensagem</span><textarea name="Mensagem" rows="4" maxlength="1500"><?= e($msg) ?></textarea></label>
    <button class="botao botao-whats" type="submit">Enviar pelo WhatsApp</button>
    <p class="nota">O WhatsApp abre com a sua mensagem pronta. É só tocar em enviar.</p>
  </form>
  <?php
}
