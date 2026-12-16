<?php
/* Lista de imóveis. O build gera uma página por finalidade, tipo e bairro (boas para o Google);
   os filtros extras (quartos, valor, características, código) rodam no navegador. */
$g = $_GET;
$f = [
  'finalidade' => in_array($g['finalidade'] ?? '', ['venda', 'aluguel'], true) ? $g['finalidade'] : '',
  'tipo'       => !empty($g['tipo']) ? tipo_por_slug($g['tipo']) : '',
  'bairro'     => !empty($g['bairro']) ? bairro_por_slug($g['bairro']) : '',
];
$res = filtrar_imoveis($f);
$total = count($res);

$cidade = cfg('cidade');
$sujeito = $f['tipo'] ? plural_tipo($f['tipo']) : 'Imóveis';
$acao = $f['finalidade'] === 'aluguel' ? ' para alugar' : ($f['finalidade'] === 'venda' ? ' à venda' : '');
$onde = $f['bairro'] ? ' ' . no_bairro($f['bairro']) . ', ' . $cidade : ' em ' . $cidade;
$h1 = $sujeito . $acao . $onde;

if ($f['bairro']) $base = 'bairro/' . slugify($f['bairro']) . '/';
else $base = 'imoveis/' . ($f['finalidade'] ? $f['finalidade'] . '/' . ($f['tipo'] ? slugify($f['tipo']) . '/' : '') : '');
$pagina_menu = $f['finalidade'] === 'aluguel' ? 'aluguel' : ($f['finalidade'] === 'venda' ? 'venda' : '');

$jsonld = [['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $h1, 'numberOfItems' => $total,
  'itemListElement' => array_map(function ($i, $n) { return ['@type' => 'ListItem', 'position' => $n + 1, 'url' => url_absoluta('imovel/' . $i['slug'] . '/')]; }, $res, array_keys($res))]];

topo([
  'titulo' => $h1,
  'descricao' => "Veja $total " . plural($total, 'opção', 'opções') . ' de ' . mb_strtolower($sujeito) . $acao . $onde . '. Fotos, valores e atendimento pelo WhatsApp com ' . cfg('corretor') . '.',
  'canonical' => url_absoluta($base),
  'pagina' => $pagina_menu,
  'jsonld' => $jsonld,
]);
$mig = ['Início' => ''];
if ($f['finalidade']) $mig[$f['finalidade'] === 'aluguel' ? 'Alugar' : 'Comprar'] = $f['tipo'] ? 'imoveis/' . $f['finalidade'] . '/' : null;
if ($f['tipo']) $mig[$f['tipo']] = null;
if ($f['bairro']) $mig[$f['bairro']] = null;
if (count($mig) === 1) $mig['Imóveis'] = null;
migalhas($mig);
$sel = function ($a, $b) { return $a === $b ? ' selected' : ''; };
?>
<section class="secao secao-busca" data-busca data-por-pagina="<?= (int)cfg('por_pagina', 12) ?>">
  <div class="wrap">
    <header class="busca-cabecalho">
      <h1><?= e($h1) ?></h1>
      <p><span data-total><?= $total ?></span> <span data-total-rotulo><?= plural($total, 'imóvel encontrado', 'imóveis encontrados') ?></span></p>
    </header>
    <div class="busca-layout">
      <aside class="filtros" aria-label="Filtros">
        <button class="filtros-abrir botao botao-contorno" type="button" aria-expanded="false">Filtrar imóveis</button>
        <form class="filtros-form" action="<?= e(url($base)) ?>" method="get">
          <label><span>Código ou palavra-chave</span><input name="q" placeholder="Ex.: <?= e(cfg('prefixo')) ?>-0001, piscina"></label>
          <?php if (!$f['finalidade']): ?><label><span>Finalidade</span><select name="finalidade"><option value="">Comprar ou alugar</option><option value="venda">Comprar</option><option value="aluguel">Alugar</option></select></label><?php endif; ?>
          <?php if (!$f['tipo']): ?><label><span>Tipo</span><select name="tipo"><option value="">Todos</option><?php foreach (cfg('tipos') as $t): ?><option value="<?= e(slugify($t)) ?>"><?= e($t) ?></option><?php endforeach; ?></select></label><?php endif; ?>
          <?php if (!$f['bairro']): ?><label><span>Bairro</span><select name="bairro"><option value="">Todos</option><?php foreach (array_keys(bairros_em_uso()) as $b): ?><option value="<?= e(slugify($b)) ?>"><?= e($b) ?></option><?php endforeach; ?></select></label><?php endif; ?>
          <div class="duas"><label><span>Quartos</span><select name="quartos"><option value="">Qualquer</option><?php for ($q = 1; $q <= 5; $q++): ?><option value="<?= $q ?>"><?= $q ?>+</option><?php endfor; ?></select></label>
          <label><span>Vagas</span><select name="vagas"><option value="">Qualquer</option><?php for ($q = 1; $q <= 4; $q++): ?><option value="<?= $q ?>"><?= $q ?>+</option><?php endfor; ?></select></label></div>
          <div class="duas"><label><span>Valor mínimo</span><input name="preco_min" inputmode="numeric" placeholder="R$"></label>
          <label><span>Valor máximo</span><input name="preco_max" inputmode="numeric" placeholder="R$"></label></div>
          <fieldset><legend>Características</legend>
            <?php foreach (cfg('caracteristicas') as $c): ?><label class="check"><input type="checkbox" name="carac[]" value="<?= e($c) ?>"> <?= e($c) ?></label><?php endforeach; ?>
          </fieldset>
          <input type="hidden" name="ordem" value="recentes">
          <button class="botao botao-ouro" type="submit">Aplicar filtros</button>
          <a class="limpar" href="<?= e(url($base)) ?>">Limpar filtros</a>
        </form>
      </aside>
      <div class="resultados">
        <div class="ordenar">
          <label>Ordenar por <select data-ordem>
            <option value="recentes">Destaques e recentes</option>
            <option value="menor">Menor valor</option>
            <option value="maior">Maior valor</option>
            <option value="area">Maior área</option>
          </select></label>
        </div>
        <?php if ($res): ?>
          <div class="grade" data-grade><?php foreach ($res as $i) card_imovel($i); ?></div>
        <?php endif; ?>
        <p class="vazio" data-vazio<?= $res ? ' hidden' : '' ?>>Nenhum imóvel encontrado com esses filtros. <a href="<?= e(whatsapp_link('Olá! Procuro um imóvel e não encontrei no site. Pode me ajudar?')) ?>" target="_blank" rel="noopener">Me conte o que você procura</a> que eu busco para você.</p>
        <p class="texto-centro"><button class="botao botao-contorno" type="button" data-mais hidden>Ver mais imóveis</button></p>
        <div class="aviso-busca">
          <p><b>Não encontrou o que procura?</b> Muitos imóveis são negociados antes de chegar ao site. Me conte o que você precisa.</p>
          <a class="botao botao-contorno" href="<?= e(whatsapp_link('Olá! Procuro ' . mb_strtolower($sujeito) . $acao . $onde . '. Pode me ajudar?')) ?>" target="_blank" rel="noopener">Pedir uma busca pelo WhatsApp</a>
        </div>
      </div>
    </div>
  </div>
</section>
<?php rodape();
