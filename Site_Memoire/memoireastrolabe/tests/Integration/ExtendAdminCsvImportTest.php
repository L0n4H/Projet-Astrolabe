<?php

namespace App\Tests\Integration;

use App\Controller\Admin\ExtendAdminController;
use App\Entity\Etat;
use App\Entity\Evenement;
use App\Entity\Groupe;
use App\Entity\Lieu;
use App\Entity\TypeEvenement;
use App\Tests\Support\DatabaseWebTestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\HttpFoundation\Request;

class ExtendAdminCsvImportTest extends DatabaseWebTestCase
{
    public function testIndexRendersTheDataPage(): void
    {
        $twig = $this->createMock(\Twig\Environment::class);
        $twig->expects(self::once())
            ->method('render')
            ->with('admin/extend_admin/donnees.html.twig', [])
            ->willReturn('data page');
        $container = new \Symfony\Component\DependencyInjection\Container();
        $container->set('twig', $twig);
        $controller = new ExtendAdminController($this->entityManager);
        $controller->setContainer($container);

        self::assertSame('data page', $controller->index()->getContent());
    }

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

    public function testParserReportsMissingFieldsAndContainsRowExceptions(): void
    {
            $path = tempnam(sys_get_temp_dir(), 'astrolabe-csv-');
            self::assertNotFalse($path);
            $header = ";Date;Date fin;Titre;Type;Organisateur;Série;Style;Suivi;Commentaire;Lieu;Capacité paramétrée;Ouverture;Horaire annoncé;Fermeture;Commentaire technique;Début;Fin;Titre alternatif;Accroche;Description;Description courte;Partenariats;Périodicité;Url;Complet;Lien billetterie;Infos billetterie;Taux Sacem;Tx SSA;Tx taxe fiscale;Tx TVA billetterie;Type prod.;Avec;Info deal prod.;Numéro d objet;Nombre de groupes;Prog.;Titre traduction;Titre alternatif traduction;Accroche traduction;Description courte traduction;Description traduction;Description traduction;Description traduction;Description traduction;Adresse;Code postal;Ville;Pays;Bon de Commande;Communication sur l'évènement;Convention;Facturation;Mise en vente;Sécurité;Ménage;SSIAP;Parking;Restauration;Convention de mise a dispo;Facturation location";
            $row = array_fill(0, 62, '');

            try {
                $content = $header."\n".implode(';', $row)."\n";
                file_put_contents($path, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $content));
                $result = (new ExtendAdminController($this->entityManager))->parseCSV($path);

                self::assertSame('error', $result['status']);
                self::assertStringContainsString('date de debut manquante', $result['e'][0]);
                self::assertStringContainsString('date de fin manquante', $result['e'][0]);

                $row[3] = 'Déclencheur exception';
                $content = $header."\n".implode(';', $row)."\n";
                file_put_contents($path, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $content));
                $controller = new class($this->entityManager) extends ExtendAdminController {
                    public function getTitre($line)
                    {
                        throw new \RuntimeException('Erreur de ligne test');
                    }
                };
                $exceptionResult = $controller->parseCSV($path);

                self::assertSame('success', $exceptionResult['status']);
                self::assertSame('Erreur de ligne test', $exceptionResult['php_e'][0]->getMessage());
            } finally {
                unlink($path);
        }
    }

    public function testCsvAccessorsMapTheExpectedColumnsAndEndDateFallsBackToStartDate(): void
    {
        $controller = new ExtendAdminController($this->entityManager);
        $row = array_map(static function (int $index): string {
            return 'column-'.$index;
        }, range(0, 61));

        $columns = [
            'getPays' => 49,
            'getDebut' => 16,
            'getFin' => 17,
            'getOrganisateur' => 5,
            'getSerie' => 6,
            'getSuivi' => 8,
            'getCommentaire' => 9,
            'getCapacite_parametree' => 11,
            'getHoraire_annonce' => 13,
            'getCommentaire_technique' => 15,
            'getTitre_alternatif' => 18,
            'getAccroche' => 19,
            'getDescription_courte' => 21,
            'getPartenariats' => 22,
            'getPeriodicite' => 23,
            'getUrl' => 24,
            'getComplet' => 25,
            'getLien_billetterie' => 26,
            'getInfos_billetterie' => 27,
            'getTaux_Sacem' => 28,
            'getTx_SSA' => 29,
            'getTx_taxe_fiscale' => 30,
            'getTx_TVA_billetterie' => 31,
            'getType_prod' => 32,
            'getAvec' => 33,
            'getInfo_deal_prod' => 34,
            'getNumero_d_objet' => 35,
            'getNombre_de_groupes' => 36,
            'getTitre_traduction' => 38,
            'getTitre_alternatif_traduction' => 39,
            'getAccroche_traduction' => 40,
            'getDescription_courte_traduction' => 41,
            'getDescription_traduction1' => 42,
            'getDescription_traduction2' => 43,
            'getDescription_traduction3' => 44,
            'getDescription_traduction4' => 45,
            'getBon_de_Commande' => 50,
            'getCommunication_sur_l_evenement' => 51,
            'getConvention' => 52,
            'getFacturation' => 53,
            'getMise_en_vente' => 54,
            'getSecurite' => 55,
            'getMenage' => 56,
            'getSSIAP' => 57,
            'getParking' => 58,
            'getRestauration' => 59,
            'getConvention_de_mise_a_dispo' => 60,
            'getFacturation_location' => 61,
        ];

        foreach ($columns as $method => $index) {
            self::assertSame($row[$index], $controller->$method($row), $method);
        }

        self::assertFalse($controller->getDate_fin(array_replace($row, [1 => '', 2 => ''])));
        $fallbackRow = array_replace($row, [1 => '14/08/2025', 2 => '', 14 => '01: 00: 00']);
        self::assertSame('2025-08-14 01:00:00', $controller->getDate_fin($fallbackRow)->format('Y-m-d H:i:s'));
    }

    public function testHeedsEndpointImportsContentFromAProvidedFileUri(): void
    {
        $directory = dirname(__DIR__, 2).'/public/uploads/heeds';
        $fileName = 'coverage-import.csv';
        $source = tempnam(sys_get_temp_dir(), 'astrolabe-heeds-');
        self::assertNotFalse($source);
        $header = ";Date;Date fin;Titre;Type;Organisateur;Série;Style;Suivi;Commentaire;Lieu;Capacité paramétrée;Ouverture;Horaire annoncé;Fermeture;Commentaire technique;Début;Fin;Titre alternatif;Accroche;Description;Description courte;Partenariats;Périodicité;Url;Complet;Lien billetterie;Infos billetterie;Taux Sacem;Tx SSA;Tx taxe fiscale;Tx TVA billetterie;Type prod.;Avec;Info deal prod.;Numéro d objet;Nombre de groupes;Prog.;Titre traduction;Titre alternatif traduction;Accroche traduction;Description courte traduction;Description traduction;Description traduction;Description traduction;Description traduction;Adresse;Code postal;Ville;Pays;Bon de Commande;Communication sur l'évènement;Convention;Facturation;Mise en vente;Sécurité;Ménage;SSIAP;Parking;Restauration;Convention de mise a dispo;Facturation location";
        $row = array_fill(0, 62, '');
        file_put_contents($source, $header."\n".implode(';', $row)."\n");

        $container = new Container();
        $container->set('parameter_bag', new ParameterBag(['heedshMapCsv' => '/public/uploads/heeds']));
        $controller = new ExtendAdminController($this->entityManager);
        $controller->setContainer($container);

        try {
            $request = Request::create('/admin/heeds', 'POST', [], [], [], [], json_encode([
                'file_name' => $fileName,
                'file_content' => 'file:///'.str_replace('\\', '/', $source),
            ]));

            $response = $controller->heeds($request);

            self::assertSame('application/json', $response->headers->get('Content-Type'));
            self::assertSame('error', json_decode($response->getContent(), true)['status']);
            self::assertFileDoesNotExist($directory.'/'.$fileName);
        } finally {
            unlink($source);
            if (is_file($directory.'/'.$fileName)) {
                unlink($directory.'/'.$fileName);
            }
        }
    }
}
