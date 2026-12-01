import { useState } from 'react';
import { Link } from '@inertiajs/react';

const MAX_VISIBLE_ERRORS = 100;

/**
 * Composant générique affichant le rapport chiffré d'une importation Excel/CSV
 * et le détail des lignes rejetées (partagé Admin & Portail Clients).
 *
 * @param {{
 *     importReport?: {
 *         total_rows: number,
 *         created_count: number,
 *         skipped_count: number,
 *         error_count: number,
 *         mode: string,
 *         aborted: boolean,
 *         errors: Array<{ row: number, name?: string|null, messages: Array<string> }>,
 *         created_names: Array<string>
 *     }|null,
 *     listUrl: string,
 *     listLabel: string,
 *     entityColumnLabel: string,
 *     entityLabelPlural: string,
 *     abortedMessage: string
 * }} props
 */
export default function SpreadsheetImportReport({
    importReport = null,
    listUrl,
    listLabel,
    entityColumnLabel,
    entityLabelPlural,
    abortedMessage,
}) {
    const [showAllErrors, setShowAllErrors] = useState(false);

    if (!importReport) {
        return null;
    }

    const errorsList = Array.isArray(importReport.errors) ? importReport.errors : [];
    const visibleErrors = showAllErrors ? errorsList : errorsList.slice(0, MAX_VISIBLE_ERRORS);
    const hasHiddenErrors = errorsList.length > MAX_VISIBLE_ERRORS && !showAllErrors;

    return (
        <section
            className="form-section-card import-report-card"
            aria-labelledby="import-report-title"
        >
            <div className="import-template-header">
                <div>
                    <h2 id="import-report-title" className="section-title">
                        {importReport.aborted ? 'Importation annulée' : "Rapport d'importation"}
                    </h2>
                    <p
                        className="section-description"
                        role={importReport.aborted ? 'alert' : 'status'}
                    >
                        {importReport.aborted
                            ? abortedMessage
                            : `${importReport.created_count} ${entityLabelPlural} créé(e)(s) sur ${importReport.total_rows} ligne(s) analysée(s).`}
                    </p>
                </div>

                {importReport.created_count > 0 && (
                    <Link href={listUrl} className="btn-primary">
                        {listLabel}
                    </Link>
                )}
            </div>

            <div className="import-summary-grid">
                <div className="import-stat-box">
                    <span className="import-stat-label">Lignes lues</span>
                    <span className="import-stat-value">{importReport.total_rows}</span>
                </div>
                <div className="import-stat-box stat-success">
                    <span className="import-stat-label">Créées</span>
                    <span className="import-stat-value">{importReport.created_count}</span>
                </div>
                <div className="import-stat-box stat-danger">
                    <span className="import-stat-label">Erreurs / Ignorées</span>
                    <span className="import-stat-value">{importReport.error_count}</span>
                </div>
            </div>

            {visibleErrors.length > 0 && (
                <div className="data-table-wrapper import-errors-table-wrap">
                    <table className="data-table org-import-errors-table" aria-label="Détail des lignes rejetées">
                        <thead>
                            <tr>
                                <th scope="col" className="import-err-col-row">Ligne</th>
                                <th scope="col" className="import-err-col-name">{entityColumnLabel}</th>
                                <th scope="col">Motif(s) du rejet</th>
                            </tr>
                        </thead>
                        <tbody>
                            {visibleErrors.map((err, idx) => {
                                const messages = Array.isArray(err.messages) ? err.messages : [];

                                return (
                                    <tr key={`${err.row}-${idx}`}>
                                        <td>
                                            <span className="table-code">#{err.row}</span>
                                        </td>
                                        <td>{err.name || 'Non renseigné(e)'}</td>
                                        <td className="import-error-messages">
                                            {messages.length > 1 ? (
                                                <ul className="import-error-list">
                                                    {messages.map((msg, msgIdx) => (
                                                        <li key={msgIdx}>{msg}</li>
                                                    ))}
                                                </ul>
                                            ) : (
                                                messages[0] || ''
                                            )}
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>

                    {hasHiddenErrors && (
                        <div className="import-errors-more-bar">
                            <button
                                type="button"
                                className="btn-secondary"
                                onClick={() => setShowAllErrors(true)}
                            >
                                Afficher toutes les erreurs ({errorsList.length})
                            </button>
                        </div>
                    )}
                </div>
            )}
        </section>
    );
}
