<?php
/* Núcleo do gerador: configuração, leitura dos imóveis, URLs e utilidades.
   O site é gerado como páginas prontas (GitHub Pages); não há PHP rodando no ar. */
if (!defined('RAIZ')) define('RAIZ', dirname(__DIR__));
mb_internal_encoding('UTF-8');
date_default_timezone_set('America/Sao_Paulo');

$CFG = require RAIZ . '/config.php';

function cfg($k, $padrao = '') { global $CFG; return isset($CFG[$k]) ? $CFG[$k] : $padrao; }
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* ---------- URLs ---------- */
function url($caminho = '') { return '/' . ltrim($caminho, '/'); }
function url_absoluta($caminho = '') { return rtrim(cfg('url'), '/') . '/' . ltrim($caminho, '/'); }
function url_imovel($i) { return url('imovel/' . $i['slug'] . '/'); }
function url_foto($i, $f, $thumb = false) { return $thumb ? $f['thumb'] : $f['src']; }
function whatsapp_link($texto = '') {
  return 'https://wa.me/' . preg_replace('/\D/', '', cfg('whatsapp')) . ($texto !== '' ? '?text=' . rawurlencode($texto) : '');
}

/* ---------- Texto ---------- */
function slugify($s) {
  $s = mb_strtolower(trim((string)$s));
  $map = ['á'=>'a','à'=>'a','â'=>'a','ã'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','í'=>'i','ì'=>'i','î'=>'i','ï'=>'i',
          'ó'=>'o','ò'=>'o','ô'=>'o','õ'=>'o','ö'=>'o','ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','ñ'=>'n','º'=>'','ª'=>''];
  $s = strtr($s, $map);
  $s = preg_replace('/[^a-z0-9]+/', '-', $s);
  return trim($s, '-');
}
function moeda_curta($v) {
  $v = (float)$v;
  if ($v <= 0) return 'Consulte';
  $s = number_format($v, 2, ',', '.');
  return 'R$ ' . (substr($s, -3) === ',00' ? substr($s, 0, -3) : $s);
}
function numero($v) {
  if (is_int($v) || is_float($v)) return $v;
  $s = preg_replace('/[^\d,\.]/', '', (string)$v);
  if ($s === '') return 0;
  if (strpos($s, ',') !== false) { $s = str_replace('.', '', $s); $s = str_replace(',', '.', $s); }
  elseif (substr_count($s, '.') > 1 || preg_match('/\.\d{3}$/', $s)) { $s = str_replace('.', '', $s); }
  return (float)$s;
}
function plural_tipo($t) {
  $especiais = ['Galpão' => 'Galpões', 'Sala comercial' => 'Salas comerciais'];
  if (isset($especiais[$t])) return $especiais[$t];
  $p = explode(' ', $t, 2);
  $p[0] = preg_match('/ão$/u', $p[0]) ? preg_replace('/ão$/u', 'ões', $p[0]) : (preg_match('/[aeiou]$/u', $p[0]) ? $p[0] . 's' : $p[0] . 'es');
  return implode(' ', $p);
}
function plural($n, $um, $varios) { return $n == 1 ? $um : $varios; }
function resumo($txt, $n = 155) {
  $t = trim(preg_replace('/\s+/', ' ', strip_tags((string)$txt)));
  return mb_strlen($t) > $n ? rtrim(mb_substr($t, 0, $n - 1), " ,.;") . '…' : $t;
}
function paragrafos($txt) {
  $blocos = preg_split("/\n\s*\n/", trim(str_replace("\r", '', (string)$txt)));
  $out = '';
  foreach ($blocos as $b) {
    $linhas = array_filter(array_map('trim', explode("\n", $b)), 'strlen');
    if (!$linhas) continue;
    $lista = true;
    foreach ($linhas as $l) if (!preg_match('/^[-•*]\s*/u', $l)) { $lista = false; break; }
    if ($lista) {
      $out .= '<ul>';
      foreach ($linhas as $l) $out .= '<li>' . e(preg_replace('/^[-•*]\s*/u', '', $l)) . '</li>';
      $out .= '</ul>';
    } else {
      $out .= '<p>' . implode('<br>', array_map('e', $linhas)) . '</p>';
    }
  }
  return $out;
}

/* ---------- Imóveis: um arquivo JSON por imóvel na pasta /imoveis (gravado pelo painel) ---------- */
function codigo_imovel($n) { return cfg('prefixo', 'IM') . '-' . str_pad((string)$n, 4, '0', STR_PAD_LEFT); }
function rotulo_finalidade($f) { return $f === 'aluguel' ? 'Aluguel' : 'Venda'; }
function rotulo_status($s) {
  $m = ['ativo' => 'Publicado', 'rascunho' => 'Rascunho', 'vendido' => 'Vendido', 'alugado' => 'Alugado', 'inativo' => 'Oculto'];
  return $m[$s] ?? $s;
}
function gerar_slug($i) {
  $partes = [$i['tipo']];
  if ((int)$i['quartos'] > 0) $partes[] = (int)$i['quartos'] . ' ' . plural((int)$i['quartos'], 'quarto', 'quartos');
  $partes[] = $i['finalidade'] === 'aluguel' ? 'para alugar' : 'a venda';
  if ($i['bairro']) $partes[] = $i['bairro'];
  $partes[] = $i['cidade'] ?: cfg('cidade');
  $partes[] = $i['codigo'];
  return slugify(implode(' ', $partes));
}
/* "no Centro", mas "na Granja Marileusa" / "na Morada da Colina" */
function no_bairro($b) {
  $prim = mb_strtolower(strtok($b, ' '));
  $fem = ['granja', 'represa', 'vila', 'chácara', 'chácaras', 'morada', 'cidade', 'nova', 'estância', 'fazenda', 'zona'];
  return (in_array($prim, $fem, true) ? 'na ' : 'no ') . $b;
}

function titulo_automatico($i) {
  $t = $i['tipo'];
  if ((int)$i['quartos'] > 0) $t .= ' com ' . (int)$i['quartos'] . ' ' . plural((int)$i['quartos'], 'quarto', 'quartos');
  $t .= $i['finalidade'] === 'aluguel' ? ' para alugar' : ' à venda';
  if ($i['bairro']) $t .= ' ' . no_bairro($i['bairro']);
  elseif ($i['cidade'] && $i['cidade'] !== cfg('cidade')) $t .= ' em ' . $i['cidade'];
  return $t;
}
function titulo_imovel($i) { return trim($i['titulo']) !== '' ? $i['titulo'] : titulo_automatico($i); }
function area_principal($i) { return (float)$i['area_construida'] > 0 ? $i['area_construida'] : $i['area_total']; }
function capa($i) { return !empty($i['fotos']) ? $i['fotos'][0] : null; }
function alt_foto($i, $n) { return titulo_imovel($i) . ', ' . ($i['cidade'] ?: cfg('cidade')) . ' - foto ' . $n; }

function miniatura_de($src) {
  // /fotos/casa-1.webp -> /fotos/miniaturas/casa-1.jpg (gerada no build)
  return '/fotos/miniaturas/' . preg_replace('/\.[a-z0-9]+$/i', '', basename($src)) . '.jpg';
}

function normalizar_imovel($d, $arquivo) {
  $num = (int)numero($d['numero'] ?? 0);
  if ($num <= 0 && preg_match('/(\d+)/', basename($arquivo), $m)) $num = (int)$m[1];
  $i = [
    'id' => $num, 'arquivo' => basename($arquivo),
    'status' => in_array($d['status'] ?? '', ['ativo', 'rascunho', 'vendido', 'alugado', 'inativo'], true) ? $d['status'] : 'rascunho',
    'destaque' => !empty($d['destaque']),
    'finalidade' => ($d['finalidade'] ?? '') === 'aluguel' ? 'aluguel' : 'venda',
    'tipo' => trim((string)($d['tipo'] ?? '')) ?: 'Casa',
    'titulo' => trim((string)($d['titulo'] ?? '')),
    'bairro' => trim((string)($d['bairro'] ?? '')),
    'condominio' => trim((string)($d['condominio'] ?? '')),
    'endereco' => trim((string)($d['endereco'] ?? '')),
    'mostrar_endereco' => !empty($d['mostrar_endereco']),
    'cidade' => trim((string)($d['cidade'] ?? '')) ?: cfg('cidade'),
    'uf' => strtoupper(trim((string)($d['uf'] ?? ''))) ?: cfg('uf'),
    'preco' => (float)numero($d['preco'] ?? 0),
    'mostrar_preco' => !array_key_exists('mostrar_preco', $d) || !empty($d['mostrar_preco']),
    'condominio_valor' => (float)numero($d['condominio_valor'] ?? 0),
    'iptu' => (float)numero($d['iptu'] ?? 0),
    'area_total' => (float)numero($d['area_total'] ?? 0),
    'area_construida' => (float)numero($d['area_construida'] ?? 0),
    'quartos' => (int)numero($d['quartos'] ?? 0), 'suites' => (int)numero($d['suites'] ?? 0),
    'banheiros' => (int)numero($d['banheiros'] ?? 0), 'vagas' => (int)numero($d['vagas'] ?? 0),
    'caracteristicas' => array_values(array_filter((array)($d['caracteristicas'] ?? []), 'strlen')),
    'descricao' => (string)($d['descricao'] ?? ''),
    'video' => trim((string)($d['video'] ?? '')),
    'criado' => (string)($d['data'] ?? ''),
  ];
  $i['atualizado'] = $i['criado'];
  $i['codigo'] = codigo_imovel($num);
  $i['fotos'] = [];
  foreach ((array)($d['fotos'] ?? []) as $f) {
    $src = is_array($f) ? ($f['foto'] ?? $f['src'] ?? '') : $f;
    if (!$src) continue;
    $src = '/' . ltrim($src, '/');
    $thumb = miniatura_de($src);
    $i['fotos'][] = ['src' => $src, 'thumb' => is_file(RAIZ . '/_site' . $thumb) ? $thumb : $src,
                     'legenda' => is_array($f) ? trim((string)($f['legenda'] ?? '')) : ''];
  }
  $i['slug'] = gerar_slug($i);
  return $i;
}

function todos_imoveis() {
  static $lista = null;
  if ($lista !== null) return $lista;
  $lista = [];
  foreach (glob(RAIZ . '/imoveis/*.json') ?: [] as $arq) {
    $d = json_decode(file_get_contents($arq), true);
    if (!is_array($d)) { fwrite(STDERR, "AVISO: arquivo inválido ignorado: " . basename($arq) . "\n"); continue; }
    $lista[] = normalizar_imovel($d, $arq);
  }
  return $lista;
}
function imovel_por_slug($slug) { foreach (todos_imoveis() as $i) if ($i['slug'] === $slug) return $i; return null; }
function imoveis_publicos() { return array_values(array_filter(todos_imoveis(), function ($i) { return in_array($i['status'], ['ativo', 'vendido', 'alugado'], true); })); }
function imoveis_ativos() { return array_values(array_filter(todos_imoveis(), function ($i) { return $i['status'] === 'ativo'; })); }

/* ---------- Filtros ---------- */
function tipo_por_slug($slug) { foreach (cfg('tipos', []) as $t) if (slugify($t) === $slug) return $t; return ''; }
function bairros_em_uso() {
  $b = [];
  foreach (imoveis_ativos() as $i) if ($i['bairro']) $b[$i['bairro']] = ($b[$i['bairro']] ?? 0) + 1;
  uksort($b, function ($x, $y) { return strcmp(slugify($x), slugify($y)); });
  return $b;
}
function bairro_por_slug($slug) {
  foreach (array_merge(array_keys(bairros_em_uso()), cfg('bairros', [])) as $b) if (slugify($b) === $slug) return $b;
  return '';
}
function filtrar_imoveis($f) {
  $lista = array_filter(imoveis_ativos(), function ($i) use ($f) {
    if (!empty($f['finalidade']) && $i['finalidade'] !== $f['finalidade']) return false;
    if (!empty($f['tipo']) && $i['tipo'] !== $f['tipo']) return false;
    if (!empty($f['bairro']) && $i['bairro'] !== $f['bairro']) return false;
    return true;
  });
  usort($lista, function ($a, $b) {
    $d = ((int)!empty($b['destaque'])) <=> ((int)!empty($a['destaque']));
    return $d !== 0 ? $d : strcmp($b['atualizado'], $a['atualizado']);
  });
  return array_values($lista);
}
