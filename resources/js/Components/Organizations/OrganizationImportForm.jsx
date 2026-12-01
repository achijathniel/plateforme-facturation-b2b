import SpreadsheetImportForm from '../Imports/SpreadsheetImportForm';

const ORGANIZATION_COLUMNS = [
    { label: 'raison_sociale *', required: true },
    { label: 'nif *', required: true },
    { label: 'email *', required: true },
    { label: 'telephone' },
    { label: 'adresse' },
    { label: 'actif (oui/non)' },
];

/**
 * Formulaire d'importation Excel / CSV d'entreprises (Administration).
 * Délègue le rendu et la logique au composant partagé SpreadsheetImportForm.
 *
 * @param {{ importReport?: Record<string, any>|null }} props
 */
export default function OrganizationImportForm({ importReport = null }) {
    return (
        <SpreadsheetImportForm
            backUrl="/admin/organizations"
            backLabel="Retour aux entreprises"
            title="Importer des entreprises (Excel / CSV)"
            subtitle="Créez plusieurs entreprises en une seule opération à partir d'un fichier tableur structuré."
            titleClassName="admin-page-title"
            subtitleClassName="admin-page-subtitle"
            templateDescription="Téléchargez le modèle pré-formaté, complétez vos entreprises puis importez-le ci-dessous (max. 5 Mo et 1 000 lignes)."
            templateUrl="/admin/organizations/import/template"
            templateFilename="modele-import-entreprises.xlsx"
            submitUrl="/admin/organizations/import"
            columns={ORGANIZATION_COLUMNS}
            skipModeDescription="Les entreprises valides sont créées immédiatement ; les doublons ou lignes invalides sont détaillés dans le rapport."
            strictModeDescription="Si une seule ligne comporte une erreur ou un doublon, aucune entreprise n'est créée."
            importReport={importReport}
            reportListUrl="/admin/organizations"
            reportListLabel="Voir la liste des entreprises"
            reportEntityColumnLabel="Entreprise"
            entityLabelPlural="entreprise(s)"
            abortedMessage="Aucune entreprise n'a été enregistrée en base."
        />
    );
}
