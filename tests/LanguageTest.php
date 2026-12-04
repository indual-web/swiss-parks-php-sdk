<?php

declare(strict_types=1);

namespace SwissParks\Sdk\Tests;

use PHPUnit\Framework\TestCase;

final class LanguageTest extends TestCase
{


	public function testOverridesSingleLabelForActiveLanguage(): void
	{

		$sdk = TestSdkFactory::create([
			'language_overrides' => [
				'de' => [
					'offer_documents_public' => 'Flyer',
				],
				'fr' => [
					'offer_documents_public' => 'Flyers',
				],
			],
		], 'de');

		$this->assertSame('Flyer', $sdk->lang->get('offer_documents_public'));
		$this->assertSame('Interne Dokumente', $sdk->lang->get('offer_internal_documents'));
	}



	public function testAppliesOverridesForNonDefaultLanguage(): void
	{

		$sdk = TestSdkFactory::create([
			'language_overrides' => [
				'de' => [
					'offer_documents_public' => 'Flyer',
				],
				'fr' => [
					'offer_documents_public' => 'Flyers',
				],
			],
		], 'fr');

		$this->assertSame('Flyers', $sdk->lang->get('offer_documents_public'));
	}



	public function testIgnoresOverridesOfOtherLanguagesAndEmptyConfig(): void
	{

		$sdk = TestSdkFactory::create([
			'language_overrides' => [
				'fr' => [
					'offer_documents_public' => 'Flyers',
				],
			],
		], 'de');

		$this->assertSame('Dokumente', $sdk->lang->get('offer_documents_public'));
	}



	public function testAppliesDefaultLanguageOverridesOnFallback(): void
	{

		$sdk = TestSdkFactory::create([
			'language_overrides' => [
				'de' => [
					'offer_documents_public' => 'Flyer',
				],
			],
		], 'unknown');

		$this->assertSame('de', $sdk->lang->langId);
		$this->assertSame('Flyer', $sdk->lang->get('offer_documents_public'));
	}


}
