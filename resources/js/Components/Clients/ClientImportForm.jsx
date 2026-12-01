import SpreadsheetImportForm from '../Imports/SpreadsheetImportForm';

const CLIENT_COLUMNS = [
    { label: 'nom *', required: true },
    { label: 'nif' },
    { label: 'email' },
    { label: 'telephone' },
    { label: 'adresse' },
    { label: 'notes' },
];

/**
 * Formulaire d'importation Excel / CSV de clients B2B pour le portail comptable.
 * Délègue le rendu et la logique au composant partagé SpreadsheetImportForm.
 *
 * @param {{ importReport?: Record<string, any>|null }} props
 */
export default function ClientImportForm({ importReport = null }) {
    return (
        <SpreadsheetImportForm
            backUrl="/portal/clients"
            backLabel="Retour à mes clients"
            title="Importer des clients (Excel / CSV)"
            subtitle="Ajoutez plusieurs entreprises clientes dans votre carnet d'adresses à partir d'un fichier Excel ou CSV."
            templateDescription="Téléchargez le modèle pré-formaté, complétez la liste de vos clients puis importez-le ci-dessous (max. 5 Mo et 1 000 lignes)."
            templateUrl="/portal/clients/import/template"
            templateFilename="modele-import-clients.xlsx"
            submitUrl="/portal/clients/import"
            columns={CLIENT_COLUMNS}
            skipModeDescription="Les clients valides sont ajoutés immédiatement ; les doublons ou lignes invalides sont détaillés dans le rapport."
            strictModeDescription="Si une seule ligne comporte une erreur ou un doublon, aucun client n'est ajouté."
            importReport={importReport}
            reportListUrl="/portal/clients"
            reportListLabel="Voir mes clients"
            reportEntityColumnLabel="Client"
            entityLabelPlural="client(s)"
            abortedMessage="Aucun client n'a été enregistré en base."
        />
    );
}
