import PortalLayout from '../../../Layouts/PortalLayout';
import ClientsIndexView from '../../../Components/Clients/ClientsIndexView';

/**
 * Page d'annuaire des clients B2B du portail comptable (Skinny Page).
 *
 * @param {{
 *     auth: { user?: { name: string, role: string, organization?: { id: number, name: string } } },
 *     organization: { id: number, name: string },
 *     clients: { data: Array<any>, links: Array<any>, from: number, to: number, total: number },
 *     filters?: { search?: string, sort_by?: string, sort_direction?: string, per_page?: number },
 *     canManageClients?: boolean
 * }} props
 */
export default function Index({ auth, organization, clients, filters = {}, canManageClients = false }) {
    return (
        <PortalLayout auth={auth} organization={organization} title="Mes Clients">
            <ClientsIndexView
                organization={organization}
                clients={clients}
                filters={filters}
                canManageClients={canManageClients}
            />
        </PortalLayout>
    );
}
