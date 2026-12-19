<?php
/**
 * Grafia do Acordo Ortográfico nos textos dos plugins.
 *
 * As traduções pt_PT de alguns plugins (o WooCommerce sobretudo) ainda usam a grafia antiga:
 * «facturação», «actualizar», «acção», «óptimo»… Este filtro troca-a pela atual em todos os textos
 * traduzidos: páginas, finalização da compra e carrinho (incluindo os blocos, que traduzem por
 * JavaScript), área de cliente, e-mails das encomendas e painel.
 *
 * A lista é fechada de propósito. Palavras que no português de Portugal continuam com a consoante
 * (secção, contacto, opção, caracteres, impacto, captar, facto, interrupção…) não estão aqui
 * e não mudam. Para mudar outro texto em concreto usa-se o Loco Translate.
 *
 * Para desligar: add_filter( 'zincomed_grafia_ativa', '__return_false' );
 *
 * Só mexe em textos que tenham tradução: um texto que ficou em inglês («Direct bank transfer») não muda.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Trocas da grafia antiga para a atual (AO90, português de Portugal).
 * Cada entrada: início da palavra antiga => início da palavra atual, em minúsculas.
 * Só apanha no início de uma palavra (ou depois dos prefixos de $prefixos), por isso «actual» muda
 * mas «contractual» não.
 */
function zincomed_grafia_trocas(): array {
	return array(
		// act- / acç-
		'actua'      => 'atua',      // actual, actualizar, actualmente, actuais
		'activ'      => 'ativ',      // activar, activo, actividade
		'acç'        => 'aç',        // acção, acções
		'acto'       => 'ato',       // acto, actos (palavra inteira: ver $inteiras)
		'transacç'   => 'transaç',
		'colecç'     => 'coleç',
		'colect'     => 'colet',
		'selecç'     => 'seleç',
		'selectiv'   => 'seletiv',
		'selector'   => 'seletor',
		'protecç'    => 'proteç',
		'direcç'     => 'direç',
		'direct'     => 'diret',     // directo, directório, directamente, director
		'correcç'    => 'correç',
		'correct'    => 'corret',    // correcto, correctamente
		'exact'      => 'exat',
		'efectu'     => 'efetu',     // efectuar, efectuado
		'efectiv'    => 'efetiv',
		'afect'      => 'afet',
		'detect'     => 'detet',
		'object'     => 'objet',
		'project'    => 'projet',
		'arquitect'  => 'arquitet',
		'electr'     => 'eletr',     // electrónico
		'eléctr'     => 'elétr',     // eléctrico
		'reflect'    => 'reflet',
		'respectiv'  => 'respetiv',
		'perspectiv' => 'perspetiv',
		'táctic'     => 'tátic',
		'abstract'   => 'abstrat',
		'dialect'    => 'dialet',
		'antárctid'  => 'antártid',
		'factur'     => 'fatur',     // factura, facturação
		// pt- / pç-
		'óptim'      => 'ótim',
		'optimiz'    => 'otimiz',
		'excepç'     => 'exceç',
		'except'     => 'excet',     // excepto, exceptuando
		'recepç'     => 'receç',
		'recept'     => 'recet',     // receptor
		'adopç'      => 'adoç',
		'adopt'      => 'adot',
	);
}

/**
 * Entradas que só valem como palavra inteira (para «acto» não apanhar «actor» ou outras).
 */
function zincomed_grafia_inteiras(): array {
	return array( 'acto', 'actos' );
}

/**
 * Regex das trocas, montada uma vez por pedido.
 */
function zincomed_grafia_regex(): string {
	static $regex = null;
	if ( null === $regex ) {
		$prefixos = '(?:des|in|re|multi|sub|auto)?';
		$inicios  = array();
		foreach ( array_keys( zincomed_grafia_trocas() ) as $antiga ) {
			if ( in_array( $antiga, zincomed_grafia_inteiras(), true ) ) {
				continue;
			}
			$inicios[] = preg_quote( $antiga, '/' );
		}
		// Mais compridas primeiro, para «transacç» ganhar a «acç».
		usort( $inicios, static fn ( $a, $b ) => mb_strlen( $b ) <=> mb_strlen( $a ) );
		$inteiras = implode( '|', array_map( static fn ( $p ) => preg_quote( $p, '/' ), zincomed_grafia_inteiras() ) );
		$regex    = '/(?<![\p{L}\p{N}_-])(?:(' . $prefixos . ')(' . implode( '|', $inicios ) . ')|(' . $inteiras . ')(?![\p{L}\p{N}_]))/iu';
	}
	return $regex;
}

/**
 * Aplica as trocas a um texto. Mantém a maiúscula inicial e as palavras todas em maiúsculas.
 */
function zincomed_grafia_corrigir( $texto ): string {
	$texto = (string) $texto;
	// Atalho: sem «ct», «cç», «pt» nem «pç» não há nada a trocar (a maioria dos textos).
	if ( '' === $texto || ! preg_match( '/[cp][tç]/iu', $texto ) ) {
		return $texto;
	}
	$trocas = zincomed_grafia_trocas();
	$saida  = preg_replace_callback(
		zincomed_grafia_regex(),
		static function ( array $m ) use ( $trocas ): string {
			if ( isset( $m[3] ) && '' !== $m[3] ) {
				$prefixo = '';
				$antiga  = $m[3];
				$nova    = 'ato' . mb_substr( $antiga, 4 ); // acto → ato, actos → atos
			} else {
				$prefixo = $m[1];
				$antiga  = $m[2];
				$nova    = $trocas[ mb_strtolower( $antiga ) ];
			}
			$inteira = $prefixo . $antiga;
			if ( mb_strtoupper( $inteira ) === $inteira && mb_strlen( $inteira ) > 1 ) {
				return mb_strtoupper( $prefixo . $nova );
			}
			// Maiúscula inicial: no prefixo, se houver, senão na própria palavra.
			if ( '' === $prefixo && mb_strtoupper( mb_substr( $antiga, 0, 1 ) ) === mb_substr( $antiga, 0, 1 ) ) {
				$nova = mb_strtoupper( mb_substr( $nova, 0, 1 ) ) . mb_substr( $nova, 1 );
			}
			return $prefixo . $nova;
		},
		$texto
	);
	return null === $saida ? $texto : $saida;
}

/**
 * Ligada? Lido uma vez por pedido: os filtros de tradução correm milhares de vezes.
 */
function zincomed_grafia_ligada(): bool {
	static $ligada = null;
	if ( null === $ligada ) {
		$ligada = (bool) apply_filters( 'zincomed_grafia_ativa', true );
	}
	return $ligada;
}

// Sem tipos nos parâmetros: outro plugin pode passar null a estes filtros.
function zincomed_grafia_gettext( $traducao, $original = '' ) {
	if ( ! is_string( $traducao ) || $traducao === $original || ! zincomed_grafia_ligada() ) {
		return $traducao;
	}
	return zincomed_grafia_corrigir( $traducao );
}
add_filter( 'gettext', 'zincomed_grafia_gettext', 20, 2 );
add_filter( 'gettext_with_context', 'zincomed_grafia_gettext', 20, 2 );

function zincomed_grafia_ngettext( $traducao, $singular = '', $plural = '' ) {
	if ( ! is_string( $traducao ) || $traducao === $singular || $traducao === $plural || ! zincomed_grafia_ligada() ) {
		return $traducao;
	}
	return zincomed_grafia_corrigir( $traducao );
}
add_filter( 'ngettext', 'zincomed_grafia_ngettext', 20, 3 );
add_filter( 'ngettext_with_context', 'zincomed_grafia_ngettext', 20, 3 );

/**
 * Traduções dos scripts (blocos do carrinho e da finalização da compra). Chega o JSON inteiro:
 * só se mexe nas traduções, nunca nas chaves (o texto original em inglês), senão deixavam de bater.
 */
function zincomed_grafia_scripts( $json ) {
	if ( ! is_string( $json ) || '' === $json || ! zincomed_grafia_ligada() || ! preg_match( '/[cp](?:t|\\\\u00e7|ç)/iu', $json ) ) {
		return $json;
	}
	$dados = json_decode( $json, true );
	if ( ! is_array( $dados ) || empty( $dados['locale_data'] ) || ! is_array( $dados['locale_data'] ) ) {
		return $json;
	}
	foreach ( $dados['locale_data'] as $dominio => $mensagens ) {
		if ( ! is_array( $mensagens ) ) {
			continue;
		}
		foreach ( $mensagens as $chave => $traducoes ) {
			if ( '' === $chave || ! is_array( $traducoes ) ) {
				continue; // '' é o cabeçalho (plural, língua)
			}
			foreach ( $traducoes as $i => $traducao ) {
				if ( is_string( $traducao ) ) {
					$dados['locale_data'][ $dominio ][ $chave ][ $i ] = zincomed_grafia_corrigir( $traducao );
				}
			}
		}
	}
	$saida = wp_json_encode( $dados );
	return false === $saida ? $json : $saida;
}
add_filter( 'load_script_translations', 'zincomed_grafia_scripts', 20 );

