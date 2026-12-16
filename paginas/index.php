<?php



$ativos = imoveis_ativos();
$destaques = array_values(array_filter($ativos, function ($i) { return !empty($i['destaque']); }));
usort($destaques, function ($a, $b) { return strcmp($b['atualizado'], $a['atualizado']); });
$recentes = $ativos;
usort($recentes, function ($a, $b) { return strcmp($b['criado'], $a['criado']); });
if (!$destaques) $destaques = array_slice($recentes, 0, 6);
$ids_dest = array_column($destaques, 'id');
$recentes = array_values(array_filter($recentes, function ($i) use ($ids_dest) { return !in_array($i['id'], $ids_dest, true); }));

$por_tipo = [];
foreach ($ativos as $i) { $k = $i['finalidade'] . '|' . $i['tipo']; $por_tipo[$k] = ($por_tipo[$k] ?? 0) + 1; }
arsort($por_tipo);

topo(['pagina' => 'inicio', 'canonical' => url_absoluta()]);
?>
<section class="hero">
  <div class="wrap">
    <p class="sobretitulo">Imobiliária em <?= e(cfg('cidade')) ?>-<?= e(cfg('uf')) ?></p>
    <h1>Imóveis à venda e para alugar em <em><?= e(cfg('cidade')) ?></em></h1>
    <p class="hero-sub">Casas, apartamentos, terrenos e imóveis em condomínio, com curadoria e atendimento consultivo do início ao fim.</p>
    <?php formulario_busca([], 'busca-hero'); ?>
    <p class="hero-codigo">Já tem o código? <a href="<?= e(url('imoveis/')) ?>?q=<?= e(cfg('prefixo')) ?>-">Buscar por código</a></p>
  </div>
</section>

<section class="secao">
  <div class="wrap">
    <div class="secao-topo">
      <div><p class="sobretitulo">Seleção</p><h2>Imóveis em destaque</h2></div>
      <a class="link-seta" href="<?= e(url('imoveis/')) ?>">Ver todos os imóveis</a>
    </div>
    <?php grade_imoveis(array_slice($destaques, 0, 6)); ?>
  </div>
</section>

<?php if ($por_tipo): ?>
<section class="secao secao-clara">
  <div class="wrap">
    <div class="secao-topo"><div><p class="sobretitulo">Categorias</p><h2>Encontre pelo tipo de imóvel</h2></div></div>
    <div class="categorias">
      <?php foreach (array_slice($por_tipo, 0, 8, true) as $k => $n): list($fin, $tipo) = explode('|', $k, 2); ?>
        <a class="categoria" href="<?= e(url('imoveis/' . $fin . '/' . slugify($tipo) . '/')) ?>">
          <b><?= e($tipo) ?></b><span><?= $fin === 'aluguel' ? 'para alugar' : 'à venda' ?> · <?= $n ?> <?= plural($n, 'imóvel', 'imóveis') ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php $bairros = bairros_em_uso(); if ($bairros): ?>
<section class="secao">
  <div class="wrap">
    <div class="secao-topo"><div><p class="sobretitulo">Regiões</p><h2>Imóveis por bairro em <?= e(cfg('cidade')) ?></h2></div></div>
    <div class="chips">
      <?php foreach ($bairros as $b => $n): ?><a class="chip" href="<?= e(url('bairro/' . slugify($b) . '/')) ?>"><?= e($b) ?> <small><?= $n ?></small></a><?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="secao secao-escura">
  <div class="wrap diferenciais">
    <div>
      <p class="sobretitulo">Como eu trabalho</p>
      <h2>Comprar bem é <em>planejar bem</em></h2>
      <p>Mais do que mostrar imóveis, eu ajudo você a decidir com segurança: análise do imóvel, da documentação e da melhor forma de pagamento para o seu momento.</p>
    </div>
    <ul class="lista-numerada">
      <li><b>Curadoria</b><span>Imóveis selecionados e conferidos, com fotos e informações completas.</span></li>
      <li><b>Segurança</b><span>Acompanhamento da proposta, da documentação e da assinatura.</span></li>
      <li><b>Planejamento</b><span>Comparação entre à vista, financiamento e consórcio para você escolher com clareza.</span></li>
    </ul>
  </div>
</section>

<?php if ($recentes): ?>
<section class="secao">
  <div class="wrap">
    <div class="secao-topo"><div><p class="sobretitulo">Novidades</p><h2>Acabaram de chegar</h2></div>
      <a class="link-seta" href="<?= e(url('imoveis/')) ?>?ordem=recentes">Ver mais</a></div>
    <?php grade_imoveis(array_slice($recentes, 0, 6)); ?>
  </div>
</section>
<?php endif; ?>

<section class="secao secao-clara">
  <div class="wrap faixa-cta">
    <div>
      <p class="sobretitulo">Proprietário</p>
      <h2>Quer vender ou alugar seu imóvel em <?= e(cfg('cidade')) ?>?</h2>
      <p>Avaliação, fotos, divulgação e acompanhamento até a assinatura. Cadastre seu imóvel e eu entro em contato.</p>
    </div>
    <a class="botao botao-escuro" href="<?= e(url('anuncie-seu-imovel/')) ?>">Anunciar meu imóvel</a>
  </div>
</section>
<?php rodape();
