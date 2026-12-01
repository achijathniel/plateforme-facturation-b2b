import { Building2 } from 'lucide-react';
import LoginForm from '../../../Components/Auth/LoginForm';

export default function Login() {
    return (
        <LoginForm
            title="Connexion Portail Entreprise"
            badgeIcon={<Building2 size={26} aria-hidden="true" />}
            headingTitle="Portail Entreprise B2B"
            headingSubtitle="Espace comptabilité et gestion des factures de votre entreprise"
            emailLabel="Adresse Email Professionnelle"
            emailPlaceholder="comptable@ivoiroise-construction.ci"
            submitButtonText="Accéder à mon espace entreprise"
            actionUrl="/portal/login"
            defaultEmail="comptable@ivoiroise-construction.ci"
            defaultPassword="password"
            helperText={
                <>
                    Ivoiroise de Construction SA : <code>comptable@ivoiroise-construction.ci</code> / <code>password</code>
                </>
            }
        />
    );
}
