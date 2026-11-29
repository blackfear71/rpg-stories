import { useTranslation } from 'react-i18next';

import { Button, Image } from 'react-bootstrap';

import flagEn from '../../../assets/icons/flag-en.svg';
import flagFr from '../../../assets/icons/flag-fr.svg';

import './Footer.css';

/**
 * Pied de page
 */
const Footer = () => {
    // Traductions
    const { i18n, t } = useTranslation();

    /**
     * Gère le changement de langue
     */
    const handleToggleLanguage = () => {
        const newLang = i18n.language === 'fr' ? 'en' : 'fr';
        i18n.changeLanguage(newLang);
    };

    /**
     * Retourne le copyright
     * @returns Copyright à afficher
     */
    const getCopyright = () => {
        const currentYear = new Date().getFullYear();
        const yearDisplay = currentYear > 2026 ? `2026–${currentYear}` : '2026';

        return `© ${yearDisplay}, RPG-Stories • v${__APP_VERSION__}`;
    };

    return (
        <footer className="footer-container">
            <div className="content-wrapper footer-content">
                <span className="footer-text">{getCopyright()}</span>

                <Button className="d-flex footer-language-toggle" onClick={handleToggleLanguage}>
                    <Image
                        src={i18n.language === 'fr' ? flagFr : flagEn}
                        alt={i18n.language === 'fr' ? t('common.french') : t('common.english')}
                        title={i18n.language === 'fr' ? t('common.french') : t('common.english')}
                        className="footer-language-flag"
                    />
                </Button>
            </div>
        </footer>
    );
};

export default Footer;
