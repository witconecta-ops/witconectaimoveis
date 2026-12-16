<?php
/* Páginas institucionais: sobre, contato, anuncie seu imóvel e consórcio. */

$p = $_GET['p'] ?? '';
$cidade = cfg('cidade');

function form_padrao($assunto, $voltar, $extra = '', $msg = '') { form_whats($assunto, $extra, $msg); }

if ($p === 'anuncie') {
  topo(['titulo' => "Anuncie seu imóvel em $cidade: venda ou aluguel", 'descricao' => "Quer vender ou alugar seu imóvel em $cidade? Avaliação, fotos, divulgação e acompanhamento até a assinatura com " . cfg('corretor') . ', ' . cfg('creci') . '.', 'pagina' => 'anuncie']);
  migalhas(['Início' => '', 'Anuncie seu imóvel' => null]);
  $tipos = '';
  foreach (cfg('tipos') as $t) $tipos .= '<option>' . e($t) . '</option>';
  $extra = '<div class="duas"><label><span>Você quer</span><select name="Quero"><option>Vender</option><option>Alugar</option><option>Vender ou alugar</option></select></label>'
    . '<label><span>Tipo do imóvel</span><select name="Tipo do imóvel">' . $tipos . '</select></label></div>'
    . '<div class="duas"><label><span>Bairro</span><input name="Bairro" maxlength="80"></label>'
    . '<label><span>Valor pretendido (opcional)</span><input name="Valor pretendido" maxlength="40" inputmode="numeric" placeholder="R$"></label></div>'
    . '<div class="duas"><label><span>Área (m²)</span><input name="Área (m²)" maxlength="20" inputmode="numeric"></label>'
    . '<label><span>Quartos</span><input name="Quartos" maxlength="5" inputmode="numeric"></label></div>';
  ?>
  <section class="secao"><div class="wrap duas-colunas">
    <div>
      <p class="sobretitulo">Proprietário</p>
      <h1>Anuncie seu imóvel em <?= e($cidade) ?></h1>
      <p class="lead">Venda ou alugue com estratégia: preço bem posicionado, boas fotos e divulgação para o público certo.</p>
      <ul class="lista-numerada">
        <li><b>Avaliação</b><span>Análise do imóvel e do mercado da região para definir um valor realista.</span></li>
        <li><b>Divulgação</b><span>Fotos profissionais, anúncio no site, portais e redes sociais.</span></li>
        <li><b>Atendimento</b><span>Filtro dos interessados, visitas acompanhadas e negociação.</span></li>
        <li><b>Segurança</b><span>Conferência da documentação e acompanhamento até a assinatura.</span></li>
      </ul>
    </div>
    <div class="cartao"><h2>Cadastre seu imóvel</h2><?php form_padrao('Captação: proprietário quer anunciar', 'anuncie-seu-imovel/', $extra); ?></div>
  </div></section>
  <?php
} elseif ($p === 'consorcio') {
  topo(['titulo' => "Consórcio de imóveis e veículos em $cidade", 'descricao' => "Planeje a compra do seu imóvel ou veículo com consórcio, sem juros e com taxa de administração. Simulação com " . cfg('corretor') . " em $cidade.", 'pagina' => 'consorcio']);
  migalhas(['Início' => '', 'Consórcio' => null]);
  ?>
  <section class="secao"><div class="wrap duas-colunas">
    <div>
      <p class="sobretitulo">Planejamento</p>
      <h1>Consórcio de imóveis e veículos em <?= e($cidade) ?></h1>
      <p class="lead">Para quem pode planejar a compra, o consórcio é uma alternativa ao financiamento. Veja como ele funciona, sem ilusão.</p>
      <ul class="lista-numerada">
        <li><b>Sem juros</b><span>Você paga taxa de administração, diluída nas parcelas.</span></li>
        <li><b>Carta reajustada</b><span>O crédito é reajustado pelo índice do plano, e as parcelas também.</span></li>
        <li><b>Contemplação</b><span>Por sorteio ou lance, sem data garantida. Ideal para quem pode esperar.</span></li>
      </ul>
      <p class="nota"><?= e(cfg('corretor')) ?> · Consultor de Consórcio Rodobens. Contemplação por sorteio ou lance. Consulte condições com a administradora.</p>
    </div>
    <div class="cartao"><h2>Peça sua simulação</h2><?php form_padrao('Simulação de consórcio', 'consorcio/', '', 'Olá! Quero simular um consórcio de imóvel/veículo no valor de R$ '); ?></div>
  </div></section>
  <?php
} elseif ($p === 'contato') {
  topo(['titulo' => 'Contato', 'descricao' => "Fale com " . cfg('corretor') . " sobre imóveis em $cidade: WhatsApp " . cfg('telefone') . ', e-mail ' . cfg('email') . '.', 'pagina' => 'contato']);
  migalhas(['Início' => '', 'Contato' => null]);
  ?>
  <section class="secao"><div class="wrap duas-colunas">
    <div>
      <p class="sobretitulo">Contato</p>
      <h1>Vamos conversar sobre o seu imóvel</h1>
      <p class="lead">O jeito mais rápido é pelo WhatsApp. Se preferir, deixe sua mensagem.</p>
      <dl class="contatos">
        <div><dt>WhatsApp</dt><dd><a href="<?= e(whatsapp_link('Olá! Vim pelo site.')) ?>" target="_blank" rel="noopener"><?= e(cfg('telefone')) ?></a></dd></div>
        <div><dt>E-mail</dt><dd><a href="mailto:<?= e(cfg('email')) ?>"><?= e(cfg('email')) ?></a></dd></div>
        <div><dt>Instagram</dt><dd><a href="https://www.instagram.com/<?= e(cfg('instagram')) ?>" target="_blank" rel="noopener">@<?= e(cfg('instagram')) ?></a></dd></div>
        <div><dt>Atendimento</dt><dd><?= e(cfg('endereco')) ?></dd></div>
      </dl>
    </div>
    <div class="cartao"><h2>Envie uma mensagem</h2><?php form_padrao('Contato pelo site', 'contato/'); ?></div>
  </div></section>
  <?php
} elseif ($p === 'sobre') {
  topo(['titulo' => 'Sobre', 'descricao' => cfg('corretor') . ', corretor de imóveis em ' . $cidade . ' (' . cfg('creci') . '). Atendimento consultivo para comprar, vender e alugar.', 'pagina' => 'sobre']);
  migalhas(['Início' => '', 'Sobre' => null]);
  ?>
  <section class="secao"><div class="wrap texto-largo">
    <p class="sobretitulo">Sobre</p>
    <h1><?= e(cfg('nome')) ?></h1>
    <p class="lead"><?= e(cfg('slogan')) ?>.</p>
    <p>Sou <?= e(cfg('corretor')) ?>, corretor de imóveis em <?= e($cidade) ?> (<?= e(cfg('creci')) ?>) e consultor de consórcio. Meu trabalho é ajudar você a comprar, vender ou alugar com segurança e planejamento, olhando para o imóvel, a documentação e a melhor forma de pagamento para o seu momento.</p>
    <p>Atendo compradores e proprietários em toda <?= e($cidade) ?>, com atenção especial para casas, apartamentos e imóveis em condomínio.</p>
    <p><a class="botao botao-ouro" href="<?= e(whatsapp_link('Olá, ' . cfg('corretor') . '! Vim pelo site.')) ?>" target="_blank" rel="noopener">Falar comigo no WhatsApp</a></p>
  </div></section>
  <?php
} else {
  fwrite(STDERR, "página desconhecida\n"); exit(1);
}
rodape();
