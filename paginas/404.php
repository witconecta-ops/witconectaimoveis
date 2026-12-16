<?php
topo(['titulo' => 'Página não encontrada', 'robots' => 'noindex, follow']);
?>
<section class="secao"><div class="wrap texto-centro">
  <p class="sobretitulo">Erro 404</p>
  <h1>Esta página não existe ou o imóvel já foi negociado</h1>
  <p>Veja outras opções disponíveis ou fale comigo pelo WhatsApp.</p>
  <p><a class="botao botao-ouro" href="<?= e(url('imoveis/')) ?>">Ver imóveis disponíveis</a></p>
</div></section>
<?php rodape();
