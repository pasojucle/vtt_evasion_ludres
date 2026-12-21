<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261221151723 extends AbstractMigration
{
        private const array ROUTES = [
        'home' => 'Page d\'accueil',
        'splash' => 'Page de lancement',
        'registration_detail' => 'Inscription',
        'club' => 'Le club',
        'school_practices' => 'L\'école vtt - disciplines',
        'school_overview' => 'L\'école vtt - présentation',
        'school_operating' => 'L\'école vtt - fonctionnement',
        'school_equipment' => 'L\'école vtt - équipement',
        'school_documentation' => 'L\'école vtt - documentation',
        'contact' => 'Contact',
        'rules' => 'Réglement intérieur',
        'legal_notices' => 'Mentions légales',
        'login_help' => 'Aide à la connexion',
        'registration_membership_fee' => 'Tarifs',
        'registration_tuto' => 'Tuto',
        'schedule' => 'Programme du club',
        'user_account' => 'Compte utilisateur',
        'links' => 'Liens',
        'default' => 'Fonds par défaut (login, formulaires ...)',
        'user_change_infos' => 'Demande de modifications d\'infos personnelles',
        'second_hand' => 'Annonces de matériel d\'occasion',
        'second_hand_contact' => 'Contact - Annonces de matériel d\'occasion',
    ];

    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE content ADD title VARCHAR(255) NOT NULL');
        foreach (self::ROUTES as $route => $title) {
            $this->addSql('UPDATE content SET title=:title WHERE id=:route', ['route' => $route, 'title' => $title]);
        }
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE content DROP title');
    }
}
