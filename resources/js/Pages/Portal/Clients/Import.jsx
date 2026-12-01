import PortalLayout from '../../../Layouts/PortalLayout';
import ClientImportForm from '../../../Components/Clients/ClientImportForm';

/**
 * Page d'importation massive de clients B2B par fichier Excel (.xlsx / .csv).
 *
 * @param {{
 *     auth: { user?: { name: string, role: string, organization?: { id: number, name: string } } },
 *     organization: { id: number, name: string },
 *     importReport?: {
 *         total_rows: number,
 *         created_count: number,
 *         skipped_count: number,
 *         error_count: number,
 *         mode: string,
 *         aborted: boolean,
 *         errors: Array<{ row: number, name?: string|null, messages: Array<string> }>,
 *         created_names: Array<string>
 *     }|null
 * }} props
 */
export default function Import({ auth, organization, importReport = null }) {
    return (
        <PortalLayout auth={auth} organization={organization} title="Importer des Clients">
            <div className="clients-scope">
                <ClientImportForm importReport={importReport} />
            </div>
        </PortalLayout>
    );
}
