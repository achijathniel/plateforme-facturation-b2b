import { Link } from '@inertiajs/react';
import { FileSpreadsheet, Plus } from 'lucide-react';
import ClientFiltersBar from './ClientFiltersBar';
import ClientsTable from './ClientsTable';
import Pagination from '../Pagination';
import useInertiaFilters from '../../Hooks/useInertiaFilters';
import { archiveClient } from '../../Utils/archiveClient';

/**
 * Vue principale de l'annuaire clients B2B pour le portail comptable.
 *
 * @param {{
 *     organization: { id: number, name: string },
 *     clients: { data: Array<any>, links: Array<any>, from: number, to: number, total: number },
 *     filters?: { search?: string, sort_by?: string, sort_direction?: string, per_page?: number },
 *     canManageClients?: boolean
 * }} props
 */
export default function ClientsIndexView({
    organization,
    clients,
    filters = {},
    canManageClients = false,
}) {
    const { values, setField, setFields, submitFilters, resetFilters, hasActiveFilters } = useInertiaFilters({
        routeUrl: '/portal/clients',
        initialFilters: filters,
        defaultValues: { search: '', sort_by: 'name', sort_direction: 'asc' },
    });

    const handleSortChange = (nextSort) => {
        const [sortBy, sortDirection] = nextSort.split(':');
        setFields({ sort_by: sortBy, sort_direction: sortDirection });
    };

    return (
        <div className="clients-scope">
            <div className="admin-page-header portal-page-header-row">
                <div>
                    <h1 className="portal-page-title">Mes Clients</h1>
                    <p className="portal-page-subtitle">
                        Carnet d'adresses B2B et suivi du chiffre d'affaires client pour{' '}
                        <strong>{organization?.name}</strong>
                    </p>
                </div>
                {canManageClients && (
                    <div className="portal-client-actions-row">
                        <Link href="/portal/clients/import" className="btn-secondary">
                            <FileSpreadsheet size={15} aria-hidden="true" />
                            <span>Importer Excel</span>
                        </Link>
                        <Link href="/portal/clients/create" className="btn-primary">
                            <Plus size={16} aria-hidden="true" />
                            <span>Nouveau client</span>
                        </Link>
                    </div>
                )}
            </div>

            <ClientFiltersBar
                search={values.search}
                sortValue={`${values.sort_by}:${values.sort_direction}`}
                hasActiveFilters={hasActiveFilters}
                onSearchChange={(val) => setField('search', val, false)}
                onSortChange={handleSortChange}
                onSubmit={submitFilters}
                onReset={resetFilters}
            />

            <div className="data-card">
                <div className="data-card-header">
                    <div className="data-card-title-group">
                        <h2 className="data-card-title">Annuaire des entreprises clientes</h2>
                        <p className="data-card-subtitle" role="status" aria-live="polite">
                            {clients?.total || 0} client(s) actif(s)
                            {hasActiveFilters && ' (filtrés)'}
                        </p>
                    </div>
                </div>

                <ClientsTable
                    clients={clients?.data || []}
                    canManage={canManageClients}
                    hasActiveFilters={hasActiveFilters}
                    onResetFilters={resetFilters}
                    onArchive={(client) => archiveClient(client, { preserveScroll: true })}
                />

                {clients?.total > 0 && clients?.links && (
                    <div className="data-card-footer">
                        <Pagination
                            links={clients.links}
                            from={clients.from}
                            to={clients.to}
                            total={clients.total}
                            itemLabel="clients"
                        />
                    </div>
                )}
            </div>
        </div>
    );
}
