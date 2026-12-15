<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Api\V1\CommandePresenterV1;
use App\Api\V2\CommandePresenterV2;
use PHPUnit\Framework\TestCase;

final class CommandePresenterTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function ligne(): array
    {
        return [
            'id' => '1',
            'client_id' => '2',
            'utilisateur_id' => null,
            'statut_id' => '2',
            'date_commande' => '2026-12-15 10:00:00',
            'note' => 'Urgent',
            'supprime_le' => null,
            'statut' => 'payee',
            'total' => 15000.0,
        ];
    }

    public function testV1ConserveLesChampsDOrigineSansLeTotal(): void
    {
        $presentee = CommandePresenterV1::presenter($this->ligne());

        $this->assertArrayNotHasKey('total', $presentee);
        $this->assertSame('1', $presentee['id']);
        $this->assertSame('2026-12-15 10:00:00', $presentee['date_commande']);
        $this->assertSame('payee', $presentee['statut']);
    }

    public function testV2FormateLeMontantEtLesTypes(): void
    {
        $presentee = CommandePresenterV2::presenter($this->ligne());

        $this->assertSame(1, $presentee['id']);
        $this->assertSame(2, $presentee['client_id']);
        $this->assertSame('2026-12-15 10:00:00', $presentee['date_commande']);
        $this->assertSame(['valeur' => 15000, 'devise' => 'MGA'], $presentee['montant']);
        $this->assertArrayNotHasKey('total', $presentee);
    }

    public function testV2MontantParDefautAZero(): void
    {
        $presentee = CommandePresenterV2::presenter([
            'id' => 3,
            'client_id' => 1,
            'statut' => 'en_attente',
            'date_commande' => '2026-12-15',
            'note' => null,
        ]);

        $this->assertSame(['valeur' => 0, 'devise' => 'MGA'], $presentee['montant']);
    }
}
