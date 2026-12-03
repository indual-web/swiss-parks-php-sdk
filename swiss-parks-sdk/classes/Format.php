<?php
/*
| Swiss Parks PHP SDK
| https://github.com/indual-web/swiss-parks-php-sdk
|
| Built by indual · www.indual.ch
|
*/

namespace SwissParks\Sdk;


class Format
{


	/**
	 * Format multi-line contact/address text: link URLs and emails, optional strong first line
	 */
	public static function autoTextFormat(?string $string, bool $firstLineStrong = false): string {

		$return = '';
		if ($string !== null && $string !== '') {

			// Process line by line so each value can become a link or stay plain text
			$isFirstLine = true;
			$newLines = explode("\n", $string);

			if (! empty($newLines)) {
				foreach ($newLines as $line) {

					// Skip list markers that appear as a lone dash
					if ($line != '-') {

						$line = trim($line);

						// Bare www-hosts are not valid URLs for filter_var without a scheme
						if (substr($line, 0, 4) == 'www.') {
							$line = 'http://' . $line;
						}

						// Optionally wrap only the first non-empty content line
						if (($firstLineStrong == true) && ($isFirstLine == true)) {
							$return .= '<strong>';
						}

						// Whole line is a URL: show host without scheme, open in a new tab
						if (! empty($line) && (filter_var($line, FILTER_VALIDATE_URL) == true)) {
							$return .= '<a href="' . $line . '" class="external_link" target="_blank">' . str_replace(['http://', 'https://'], '', $line) . '</a><br>';
						}

						// Whole line is an email: use obfuscated mailto to hinder scrapers
						else if (! empty($line) && (filter_var($line, FILTER_VALIDATE_EMAIL) == true)) {
							$return .= self::safeMailto($line, $line, ['class' => 'email_link']) . '<br>';
						}

						// Plain text line
						else {
							$return .= $line . '<br>';
						}

						// Close the optional strong wrapper after the first line
						if (($firstLineStrong == true) && ($isFirstLine == true)) {
							$return .= '</strong>';
							$firstLineStrong = false;
						}
					}
				}
			}

			// Collapse accidental double breaks from empty lines
			$return = str_replace('<br><br>', '<br>', $return);

		}

		return $return;
	}


	/**
	 * Overwrite Auto-linker:
	 * Include also dash sign at the end of an url (improved regex).
	 *
	 * Automatically links URL and Email addresses.
	 * Note: There's a bit of extra code here to deal with
	 * URLs or emails that end in a period. We'll strip these
	 * Off and add them after the link.
	 */
	public static function autoLink(string $str, string $type = 'both', bool $popup = FALSE): string {

		// Find and replace any URLs.
		if ($type !== 'email' && preg_match_all('#(\w*://|www\.)[a-z0-9äöü]+(-+[a-z0-9äöü]+)*(\.[a-z0-9äöü]+(-+[a-z0-9äöü]+)*)+(/([^\s()<>;]+\w)?/?)?#i', $str, $matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER))
		{
			// Set our target HTML if using popup links.
			$target = ($popup) ? ' target="_blank" rel="noopener"' : '';

			// We process the links in reverse order (last -> first) so that
			// the returned string offsets from preg_match_all() are not
			// moved as we add more HTML.
			foreach (array_reverse($matches) as $match)
			{
				// $match[0] is the matched string/link
				// $match[1] is either a protocol prefix or 'www.'
				//
				// With PREG_OFFSET_CAPTURE, both of the above is an array,
				// where the actual value is held in [0] and its offset at the [1] index.
				$a = '<a href="' . (strpos($match[1][0], '/') ? '' : 'http://') . $match[0][0] . '"' . $target . '>' . $match[0][0] . '</a>';
				$str = substr_replace($str, $a, $match[0][1], strlen($match[0][0]));
			}
		}

		// Find and replace any emails.
		if ($type !== 'url' && preg_match_all('#([\w\.\-\+]+@[a-z0-9\-]+\.[a-z0-9\-\.]+[^[:punct:]\s])#i', $str, $matches, PREG_OFFSET_CAPTURE))
		{
			foreach (array_reverse($matches[0]) as $match)
			{
				if (filter_var($match[0], FILTER_VALIDATE_EMAIL) !== FALSE)
				{
					$str = substr_replace($str, self::safeMailto($match[0]), $match[1], strlen($match[0]));
				}
			}
		}

		return $str;
	}



	/**
	 * Transform newlines to paragraphs
	 */
	public static function nl2p(mixed $text): string {

		return '<p>' . str_replace(["\r\n", "\r", "\n"], '</p><p>', $text) . '</p>';
	}



	/**
	 * Encoded Mailto Link
	 *
	 * Create a spam-protected mailto link written in Javascript
	 */
	public static function safeMailto(string $email, string $title = '', array|string $attributes = ''): string {

		$title = (string) $title;
		if ($title == "") {
			$title = $email;
		}

		// Build the anchor as character chunks; values prefixed with "|" are written as HTML entities
		for ($i = 0; $i < 16; $i++) {
			$x[] = substr('<a href="mailto:', $i, 1);
		}

		// Encode the address so it never appears as plain text in the HTML source
		for ($i = 0; $i < strlen($email); $i++) {
			$x[] = "|" . ord(substr($email, $i, 1));
		}

		$x[] = '"';

		// Optional HTML attributes: array values are entity-encoded, string attrs are left as-is
		if ($attributes != '') {
			if (is_array($attributes)) {
				foreach ($attributes as $key => $val) {
					$x[] =  ' ' . $key . '="';
					for ($i = 0; $i < strlen($val); $i++) {
						$x[] = "|" . ord(substr($val, $i, 1));
					}
					$x[] = '"';
				}
			}
			else {
				for ($i = 0; $i < strlen($attributes); $i++) {
					$x[] = substr($attributes, $i, 1);
				}
			}
		}

		$x[] = '>';

		// Link text: ASCII as entities; multi-byte UTF-8 sequences are decoded to a single code point
		$temp = [];
		for ($i = 0; $i < strlen($title); $i++) {
			$ordinal = ord($title[$i]);

			if ($ordinal < 128) {
				$x[] = "|" . $ordinal;
			}
			else {
				if (count($temp) == 0) {
					$count = ($ordinal < 224) ? 2 : 3;
				}

				$temp[] = $ordinal;
				if (count($temp) == $count) {
					$number = ($count == 3) ? (($temp['0'] % 16) * 4096) + (($temp['1'] % 64) * 64) + ($temp['2'] % 64) : (($temp['0'] % 32) * 64) + ($temp['1'] % 64);
					$x[] = "|" . $number;
					$count = 1;
					$temp = [];
				}
			}
		}

		$x[] = '<'; $x[] = '/'; $x[] = 'a'; $x[] = '>';

		// Reverse so the JS loop can reconstruct the markup without the full address in source order
		$x = array_reverse($x);
		ob_start();

	?><script type="text/javascript">
	//<![CDATA[
	var l=new Array();
	<?php
	$i = 0;
	foreach ($x as $val){ ?>l[<?php echo $i++; ?>]='<?php echo $val; ?>';<?php } ?>

	for (var i = l.length-1; i >= 0; i=i-1){
	if (l[i].substring(0, 1) == '|') document.write("&#"+unescape(l[i].substring(1))+";");
	else document.write(unescape(l[i]));}
	//]]>
	</script><?php

		$buffer = ob_get_contents();
		ob_end_clean();
		return $buffer;
	}



	/**
	 * Create a web friendly URL slug from a string.
	 *
	 * Although supported, transliteration is discouraged because
	 *     1) most web browsers support UTF-8 characters in URLs
	 *     2) transliteration causes a loss of information
	 *
	 * Author: Sean Murphy <sean@iamseanmurphy.com>
	 * Copyright 2012 Sean Murphy. All rights reserved.
	 * License: http://creativecommons.org/publicdomain/zero/1.0/
	 */
	public static function urlSlug(string $str, array $options = []): string {

		// Make sure string is in UTF-8 and strip invalid UTF-8 characters
		$str = mb_convert_encoding((string)$str, 'UTF-8', mb_list_encodings());

		$defaults = [
			'delimiter' => '-',
			'limit' => null,
			'lowercase' => true,
			'replacements' => [],
			'transliterate' => false,
		];

		// Merge options
		$options = array_merge($defaults, $options);

		$charMap = [
			// Latin
			'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A', 'Æ' => 'AE', 'Ç' => 'C',
			'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E', 'Ì' => 'I', 'Í' => 'I', 'Î' => 'I', 'Ï' => 'I',
			'Ð' => 'D', 'Ñ' => 'N', 'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O', 'Ő' => 'O',
			'Ø' => 'O', 'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Ű' => 'U', 'Ý' => 'Y', 'Þ' => 'TH',
			'ß' => 'ss',
			'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'æ' => 'ae', 'ç' => 'c',
			'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
			'ð' => 'd', 'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ő' => 'o',
			'ø' => 'o', 'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ű' => 'u', 'ý' => 'y', 'þ' => 'th',
			'ÿ' => 'y',
			// Latin symbols
			'©' => '(c)',
			// Greek
			'Α' => 'A', 'Β' => 'B', 'Γ' => 'G', 'Δ' => 'D', 'Ε' => 'E', 'Ζ' => 'Z', 'Η' => 'H', 'Θ' => '8',
			'Ι' => 'I', 'Κ' => 'K', 'Λ' => 'L', 'Μ' => 'M', 'Ν' => 'N', 'Ξ' => '3', 'Ο' => 'O', 'Π' => 'P',
			'Ρ' => 'R', 'Σ' => 'S', 'Τ' => 'T', 'Υ' => 'Y', 'Φ' => 'F', 'Χ' => 'X', 'Ψ' => 'PS', 'Ω' => 'W',
			'Ά' => 'A', 'Έ' => 'E', 'Ί' => 'I', 'Ό' => 'O', 'Ύ' => 'Y', 'Ή' => 'H', 'Ώ' => 'W', 'Ϊ' => 'I',
			'Ϋ' => 'Y',
			'α' => 'a', 'β' => 'b', 'γ' => 'g', 'δ' => 'd', 'ε' => 'e', 'ζ' => 'z', 'η' => 'h', 'θ' => '8',
			'ι' => 'i', 'κ' => 'k', 'λ' => 'l', 'μ' => 'm', 'ν' => 'n', 'ξ' => '3', 'ο' => 'o', 'π' => 'p',
			'ρ' => 'r', 'σ' => 's', 'τ' => 't', 'υ' => 'y', 'φ' => 'f', 'χ' => 'x', 'ψ' => 'ps', 'ω' => 'w',
			'ά' => 'a', 'έ' => 'e', 'ί' => 'i', 'ό' => 'o', 'ύ' => 'y', 'ή' => 'h', 'ώ' => 'w', 'ς' => 's',
			'ϊ' => 'i', 'ΰ' => 'y', 'ϋ' => 'y', 'ΐ' => 'i',
			// Turkish
			'Ş' => 'S', 'İ' => 'I', 'Ç' => 'C', 'Ü' => 'U', 'Ö' => 'O', 'Ğ' => 'G',
			'ş' => 's', 'ı' => 'i', 'ç' => 'c', 'ü' => 'u', 'ö' => 'o', 'ğ' => 'g',
			// Russian
			'А' => 'A', 'Б' => 'B', 'В' => 'V', 'Г' => 'G', 'Д' => 'D', 'Е' => 'E', 'Ё' => 'Yo', 'Ж' => 'Zh',
			'З' => 'Z', 'И' => 'I', 'Й' => 'J', 'К' => 'K', 'Л' => 'L', 'М' => 'M', 'Н' => 'N', 'О' => 'O',
			'П' => 'P', 'Р' => 'R', 'С' => 'S', 'Т' => 'T', 'У' => 'U', 'Ф' => 'F', 'Х' => 'H', 'Ц' => 'C',
			'Ч' => 'Ch', 'Ш' => 'Sh', 'Щ' => 'Sh', 'Ъ' => '', 'Ы' => 'Y', 'Ь' => '', 'Э' => 'E', 'Ю' => 'Yu',
			'Я' => 'Ya',
			'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'yo', 'ж' => 'zh',
			'з' => 'z', 'и' => 'i', 'й' => 'j', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o',
			'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'c',
			'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sh', 'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu',
			'я' => 'ya',
			// Ukrainian
			'Є' => 'Ye', 'І' => 'I', 'Ї' => 'Yi', 'Ґ' => 'G',
			'є' => 'ye', 'і' => 'i', 'ї' => 'yi', 'ґ' => 'g',
			// Czech
			'Č' => 'C', 'Ď' => 'D', 'Ě' => 'E', 'Ň' => 'N', 'Ř' => 'R', 'Š' => 'S', 'Ť' => 'T', 'Ů' => 'U',
			'Ž' => 'Z',
			'č' => 'c', 'ď' => 'd', 'ě' => 'e', 'ň' => 'n', 'ř' => 'r', 'š' => 's', 'ť' => 't', 'ů' => 'u',
			'ž' => 'z',
			// Polish
			'Ą' => 'A', 'Ć' => 'C', 'Ę' => 'e', 'Ł' => 'L', 'Ń' => 'N', 'Ó' => 'o', 'Ś' => 'S', 'Ź' => 'Z',
			'Ż' => 'Z',
			'ą' => 'a', 'ć' => 'c', 'ę' => 'e', 'ł' => 'l', 'ń' => 'n', 'ó' => 'o', 'ś' => 's', 'ź' => 'z',
			'ż' => 'z',
			// Latvian
			'Ā' => 'A', 'Č' => 'C', 'Ē' => 'E', 'Ģ' => 'G', 'Ī' => 'i', 'Ķ' => 'k', 'Ļ' => 'L', 'Ņ' => 'N',
			'Š' => 'S', 'Ū' => 'u', 'Ž' => 'Z',
			'ā' => 'a', 'č' => 'c', 'ē' => 'e', 'ģ' => 'g', 'ī' => 'i', 'ķ' => 'k', 'ļ' => 'l', 'ņ' => 'n',
			'š' => 's', 'ū' => 'u', 'ž' => 'z'
		];

		// Make custom replacements
		$str = preg_replace(array_keys($options['replacements']), $options['replacements'], $str);

		// Transliterate characters to ASCII
		if ($options['transliterate']) {
			$str = str_replace(array_keys($charMap), $charMap, $str);
		}

		// Replace non-alphanumeric characters with our delimiter
		$str = preg_replace('/[^\p{L}\p{Nd}]+/u', $options['delimiter'], $str);

		// Remove duplicate delimiters
		$str = preg_replace('/(' . preg_quote($options['delimiter'], '/') . '){2,}/', '$1', $str);

		// Truncate slug to max. characters
		$str = mb_substr($str, 0, ($options['limit'] ? $options['limit'] : mb_strlen($str, 'UTF-8')), 'UTF-8');

		// Remove delimiter from ends
		$str = trim($str, $options['delimiter']);

		return $options['lowercase'] ? mb_strtolower($str, 'UTF-8') : $str;
	}



	/**
	 * Set the first char of a string to uppercase, even if its a multibyte char
	 */
	public static function ucfirstUtf8(string $str): string {

	  $a = mb_strtoupper(mb_substr($str, 0, 1, 'UTF-8'), 'UTF-8');
	  return $a . mb_substr($str, 1, null, 'UTF-8');
	}



	/**
	 * Check if string contains html tags
	 */
	public static function containsHtmlTags(string $string): bool {

		return strlen($string) != strlen(strip_tags($string));
	}



	/**
	 * Auto-link URLs and emails in HTML text nodes only (skips tags and existing anchors)
	 */
	public static function autoLinkHtml(string $str, string $type = 'both', bool $popup = false): string
	{

		// Split into tags and text nodes so we never rewrite attribute values
		$parts = preg_split('/(<[^>]+>)/', $str, -1, PREG_SPLIT_DELIM_CAPTURE);
		if ($parts === false) {
			return self::autoLink($str, $type, $popup);
		}

		$result = '';
		$insideAnchor = 0;

		foreach ($parts as $part) {
			if ($part === '') {
				continue;
			}

			// HTML tag: track <a> nesting, never auto-link attributes
			if ($part[0] === '<') {
				if (preg_match('/^<\s*a\b/i', $part) === 1) {

					// Self-closing <a ... /> does not wrap following text
					if (preg_match('/\/\s*>$/', $part) !== 1) {
						$insideAnchor++;
					}
				}
				else if (preg_match('/^<\s*\/\s*a\b/i', $part) === 1) {
					$insideAnchor = max(0, $insideAnchor - 1);
				}

				$result .= $part;
				continue;
			}

			// Text node inside an existing link: leave as-is
			if ($insideAnchor > 0) {
				$result .= $part;
				continue;
			}

			// Bare URLs and emails in free text only
			$result .= self::autoLink($part, $type, $popup);
		}

		return $result;
	}



	/**
	 * Output text with or without html tags
	 */
	public static function outputText(string $text): string
	{

		// HTML (e.g. from XML export): keep markup, still auto-link bare URLs in text
		if (self::containsHtmlTags($text)) {
			return self::autoLinkHtml($text, 'both', true);
		}

		// Plain text: preserve line breaks, then auto-link
		return self::autoLink(nl2br($text), 'both', true);
	}



	/**
	 * Truncate HTML string safely; falls back to stripped plain text if truncation leaves unclosed tags
	 */
	public static function truncateHtml(string $html, int $length, string $allowedTags = '<a>', string $suffix = '...'): string
	{

		$filtered = strip_tags($html, $allowedTags);
		if (mb_strlen($filtered) <= $length) {
			return $filtered;
		}

		$truncated = mb_substr($filtered, 0, $length);
		$hasUnclosedTag = (bool) preg_match('/<[^>]*$/', $truncated);

		if (! $hasUnclosedTag) {
			$voidTags = ['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr'];
			preg_match_all('/<([a-z][a-z0-9]*)\b[^>]*?(?<!\/)>/i', $truncated, $openMatches);
			preg_match_all('/<\/([a-z][a-z0-9]*)\s*>/i', $truncated, $closeMatches);

			$openTags = array_values(array_filter(
				array_map('strtolower', $openMatches[1]),
				static fn(string $tag): bool => ! in_array($tag, $voidTags, true)
			));
			$closeTags = array_map('strtolower', $closeMatches[1]);

			$hasUnclosedTag = array_count_values($openTags) != array_count_values($closeTags);
		}

		if ($hasUnclosedTag) {
			$plain = strip_tags($html);
			return (mb_strlen($plain) > $length) ? mb_substr($plain, 0, $length) . $suffix : $plain;
		}

		return $truncated . $suffix;
	}

}
