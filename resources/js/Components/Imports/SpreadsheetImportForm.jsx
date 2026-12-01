import { useRef } from 'react';
import { Link, useForm } from '@inertiajs/react';
import { Download, Upload } from 'lucide-react';
import SpreadsheetImportReport from './SpreadsheetImportReport';

/**
 * Formulaire générique d'importation Excel / CSV avec téléchargement de modèle
 * et rapport détaillé réutilisable entre l'Admin (Entreprises) et le Portail (Clients).
 *
 * @param {{
 *     backUrl: string,
 *     backLabel: string,
 *     title: string,
 *     subtitle: string,
 *     titleClassName?: string,
 *     subtitleClassName?: string,
 *     templateDescription: string,
 *     templateUrl: string,
 *     templateFilename: string,
 *     submitUrl: string,
 *     columns: Array<{ label: string, required?: boolean }>,
 *     skipModeDescription: string,
 *     strictModeDescription: string,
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
 *     reportListUrl: string,
 *     reportListLabel: string,
 *     reportEntityColumnLabel: string,
 *     entityLabelPlural: string,
 *     abortedMessage: string
 * }} props
 */
export default function SpreadsheetImportForm({
    backUrl,
    backLabel,
    title,
    subtitle,
    titleClassName = 'portal-page-title',
    subtitleClassName = 'portal-page-subtitle',
    templateDescription,
    templateUrl,
    templateFilename,
    submitUrl,
    columns = [],
    skipModeDescription,
    strictModeDescription,
    importReport = null,
    reportListUrl,
    reportListLabel,
    reportEntityColumnLabel,
    entityLabelPlural,
    abortedMessage,
}) {
    const fileInputRef = useRef(null);

    const { data, setData, post, processing, errors, reset, clearErrors } = useForm({
        file: null,
        mode: 'skip_errors',
    });

    const handleFileChange = (e) => {
        const selectedFile = e.target.files?.[0] || null;
        clearErrors('file');
        setData('file', selectedFile);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (processing) return;

        post(submitUrl, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                reset('file');
                if (fileInputRef.current) {
                    fileInputRef.current.value = '';
                }
            },
        });
    };

    return (
        <div className="org-import-container">
            {/* Fil d'Ariane & En-tête */}
            <div className="org-import-header">
                <div className="breadcrumb-nav">
                    <Link href={backUrl} className="breadcrumb-link">
                        <span aria-hidden="true">← </span>
                        <span>{backLabel}</span>
                    </Link>
                </div>
                <h1 className={titleClassName}>{title}</h1>
                <p className={subtitleClassName}>{subtitle}</p>
            </div>

            {/* Carte 1 : Modèle Excel & Colonnes attendues */}
            <div className="form-section-card org-import-section-gap">
                <div className="import-template-header">
                    <div>
                        <h2 className="section-title">1. Modèle de fichier &amp; Format attendu</h2>
                        <p className="section-description">{templateDescription}</p>
                    </div>
                    <a
                        href={templateUrl}
                        className="btn-secondary import-download-btn"
                        download={templateFilename}
                    >
                        <Download size={15} aria-hidden="true" />
                        <span>Télécharger le modèle Excel (.xlsx)</span>
                    </a>
                </div>

                <ul
                    className="import-columns-grid"
                    aria-label="Colonnes attendues dans le tableur"
                    style={{ listStyle: 'none', padding: 0 }}
                >
                    {columns.map((col) => (
                        <li
                            key={col.label}
                            className={`import-col-chip ${col.required ? 'required' : ''}`}
                        >
                            <span>{col.label}</span>
                            {col.required && <span className="sr-only"> (obligatoire)</span>}
                        </li>
                    ))}
                </ul>
            </div>

            {/* Carte 2 : Upload & Stratégie */}
            <form onSubmit={handleSubmit} className="invoice-create-form" noValidate>
                <div className="form-section-card">
                    <h2 className="section-title">2. Sélectionner le fichier et le mode d'import</h2>
                    <p className="section-description">
                        Formats acceptés : <strong>.xlsx</strong> et <strong>.csv</strong> (séparateur virgule ou point-virgule).
                    </p>

                    <div className="form-group org-import-field-gap">
                        <label htmlFor="excel-file" className="form-label required">
                            Fichier Excel ou CSV
                        </label>
                        <div className={`import-dropzone ${errors.file ? 'has-error' : ''}`}>
                            <input
                                ref={fileInputRef}
                                id="excel-file"
                                name="file"
                                type="file"
                                accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv"
                                onChange={handleFileChange}
                                className="import-file-input"
                                aria-required="true"
                                aria-invalid={!!errors.file}
                                aria-describedby={errors.file ? 'excel-file-help excel-file-error' : 'excel-file-help'}
                                required
                            />
                            <p id="excel-file-help" className="import-file-help">
                                {data.file
                                    ? `Fichier sélectionné : ${data.file.name} (${Math.max(1, Math.round(data.file.size / 1024))} Ko)`
                                    : 'Aucun fichier sélectionné — formats .xlsx ou .csv (5 Mo max).'}
                            </p>
                        </div>
                        {errors.file && (
                            <span id="excel-file-error" className="field-error-text" role="alert">
                                {errors.file}
                            </span>
                        )}
                    </div>

                    <fieldset
                        role="radiogroup"
                        aria-required="true"
                        className="import-mode-fieldset org-import-fieldset-gap"
                        aria-invalid={!!errors.mode}
                        aria-describedby={errors.mode ? 'import-mode-error' : undefined}
                    >
                        <legend className="form-label">Comportement en cas de doublon ou d'erreur sur une ligne</legend>
                        <div className="import-mode-options">
                            <label className="import-mode-option" htmlFor="mode-skip">
                                <input
                                    id="mode-skip"
                                    type="radio"
                                    name="mode"
                                    value="skip_errors"
                                    checked={data.mode === 'skip_errors'}
                                    onChange={(e) => setData('mode', e.target.value)}
                                />
                                <span className="import-mode-content">
                                    <span className="import-mode-title">Ignorer les erreurs et importer les lignes valides (Recommandé)</span>
                                    <span className="import-mode-desc">{skipModeDescription}</span>
                                </span>
                            </label>

                            <label className="import-mode-option" htmlFor="mode-strict">
                                <input
                                    id="mode-strict"
                                    type="radio"
                                    name="mode"
                                    value="strict"
                                    checked={data.mode === 'strict'}
                                    onChange={(e) => setData('mode', e.target.value)}
                                />
                                <span className="import-mode-content">
                                    <span className="import-mode-title">Mode strict (tout ou rien)</span>
                                    <span className="import-mode-desc">{strictModeDescription}</span>
                                </span>
                            </label>
                        </div>
                        {errors.mode && (
                            <span id="import-mode-error" className="field-error-text" role="alert">
                                {errors.mode}
                            </span>
                        )}
                    </fieldset>
                </div>

                <div className="import-actions-bar">
                    <Link href={backUrl} className="btn-secondary">
                        Annuler
                    </Link>
                    <button
                        type="submit"
                        disabled={processing}
                        className="btn-primary"
                    >
                        <Upload size={16} aria-hidden="true" />
                        <span>{processing ? 'Importation en cours...' : "Lancer l'import"}</span>
                    </button>
                </div>
            </form>

            {/* Région live persistante pour l'annonce vocale du rapport après soumission */}
            <div className="sr-only" role="status" aria-live="polite" aria-atomic="true">
                {importReport
                    ? (importReport.aborted
                        ? abortedMessage
                        : `${importReport.created_count} ${entityLabelPlural} créé(e)(s) sur ${importReport.total_rows} ligne(s) analysée(s).`)
                    : ''}
            </div>

            {/* Carte 3 : Rapport d'exécution */}
            <SpreadsheetImportReport
                importReport={importReport}
                listUrl={reportListUrl}
                listLabel={reportListLabel}
                entityColumnLabel={reportEntityColumnLabel}
                entityLabelPlural={entityLabelPlural}
                abortedMessage={abortedMessage}
            />
        </div>
    );
}
