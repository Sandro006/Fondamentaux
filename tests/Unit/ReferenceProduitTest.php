<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\ReferenceProduit;
use PHPUnit\Framework\TestCase;

final class ReferenceProduitTest extends TestCase
{
    public function testPrefixeDepuisNomCategorie(): void
    {
        $this->assertSame('ECR', ReferenceProduit::prefixe('Écriture'));
        $this->assertSame('ECR', ReferenceProduit::prefixe('  écriture  '));
        $this->assertSame('PAP', ReferenceProduit::prefixe('Papier'));
        $this->assertSame('FOU', ReferenceProduit::prefixe('Fournitures'));
        $this->assertSame('SCO', ReferenceProduit::prefixe('Scolaire'));
        $this->assertSame('CAT', ReferenceProduit::prefixe('---'));
        $this->assertSame('CAT', ReferenceProduit::prefixe(''));
    }

    public function testProchaineReferencePartDeUn(): void
    {
        $this->assertSame('ECR-001', ReferenceProduit::prochaineReference('ECR', []));
    }

    public function testProchaineReferenceIgnoreLesReferencesNonConformes(): void
    {
        $this->assertSame(
            'ECR-005',
            ReferenceProduit::prochaineReference('ecr', ['ECR-001', 'ECR-004', 'AUT-009', 'ECR-ABC'])
        );
    }

    public function testProchaineReferenceGereLesGrandsNumeros(): void
    {
        $this->assertSame('ECR-1000', ReferenceProduit::prochaineReference('ECR', ['ECR-999']));
    }

    public function testNumeroReference(): void
    {
        $this->assertSame(42, ReferenceProduit::numeroReference(' ecr-042 ', 'ECR'));
        $this->assertNull(ReferenceProduit::numeroReference('PAP-042', 'ECR'));
        $this->assertNull(ReferenceProduit::numeroReference('ECR-000', 'ECR'));
    }
}
