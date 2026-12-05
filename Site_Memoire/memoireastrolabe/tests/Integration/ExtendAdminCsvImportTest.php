<?php

namespace App\Tests\Integration;

use App\Controller\Admin\ExtendAdminController;
use App\Entity\Etat;
use App\Entity\Evenement;
use App\Entity\Groupe;
use App\Entity\Lieu;
use App\Entity\TypeEvenement;
use App\Tests\Support\DatabaseWebTestCase;

class ExtendAdminCsvImportTest extends DatabaseWebTestCase
{
    public function testValidProgrammingCsvImportsEventAndRelatedReferenceData(): void
    {
        foreach (['Validé et affiché', 'Validé et caché', 'En attente de validation', 'Importé et à valider'] as $label) {
            $this->entityManager->persist((new Etat())->setStatut($label));
        }
        $this->entityManager->flush();

        $path = tempnam(sys_get_temp_dir(), 'astrolabe-csv-');
        self::assertNotFalse($path);

        try {
            $header = ";Date;Date fin;Titre;Type;Organisateur;Série;Style;Suivi;Commentaire;Lieu;Capacité paramétrée;Ouverture;Horaire annoncé;Fermeture;Commentaire technique;Début;Fin;Titre alternatif;Accroche;Description;Description courte;Partenariats;Périodicité;Url;Complet;Lien billetterie;Infos billetterie;Taux Sacem;Tx SSA;Tx taxe fiscale;Tx TVA billetterie;Type prod.;Avec;Info deal prod.;Numéro d objet;Nombre de groupes;Prog.;Titre traduction;Titre alternatif traduction;Accroche traduction;Description courte traduction;Description traduction;Description traduction;Description traduction;Description traduction;Adresse;Code postal;Ville;Pays;Bon de Commande;Communication sur l'évènement;Convention;Facturation;Mise en vente;Sécurité;Ménage;SSIAP;Parking;Restauration;Convention de mise a dispo;Facturation location";
            $row = array_fill(0, 62, '');
            $row[1] = '01/02/2026';
            $row[2] = '02/02/2026';
            $row[3] = 'Concert importé';
            $row[4] = 'Concert';
            $row[7] = 'Rock';
            $row[10] = 'Salle importée';
            $row[12] = '20: 30: 00';
            $row[14] = '01: 00: 00';
            $row[20] = 'Description importée';
            $row[37] = 'Groupe importé';
            $row[46] = '1 rue du test';
            $row[47] = '75001';
            $row[48] = 'Paris';
            $row[49] = 'France';
            $content = $header."\n".implode(';', $row)."\n";
            file_put_contents($path, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $content));

            $result = (new ExtendAdminController($this->entityManager))->parseCSV($path);

            self::assertSame('success', $result['status'], json_encode($result));
            self::assertSame(1, $this->entityManager->getRepository(Evenement::class)->count([]));
            self::assertSame('Concert importé', $this->entityManager->getRepository(Evenement::class)->findOneBy([])->getTitre());
            self::assertSame(1, $this->entityManager->getRepository(TypeEvenement::class)->count([]));
            self::assertSame(1, $this->entityManager->getRepository(Lieu::class)->count([]));
            self::assertSame(1, $this->entityManager->getRepository(Groupe::class)->count([]));
        } finally {
            unlink($path);
        }
    }

    public function testParserRejectsUnexpectedCsvHeader(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'astrolabe-csv-');
        self::assertNotFalse($path);

        try {
            file_put_contents($path, "wrong;header\nvalue;row\n");

            $result = (new ExtendAdminController($this->entityManager))->parseCSV($path);

            self::assertSame('error', $result['status']);
            self::assertStringContainsString('format de fichier incorrect', $result['e'][0]);
        } finally {
            unlink($path);
        }
    }
}
