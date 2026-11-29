import { Outlet, useLocation } from 'react-router';

import { Footer, NavBar } from '../../../components/shared';

import './Layout.css';

/**
 * Zone d'affichage globale
 */
const Layout = () => {
    const location = useLocation();

    return (
        <div className="d-flex flex-column layout-container">
            {/* Barre de navigation */}
            {location.pathname !== '/' && <NavBar />}

            {/* Contenu */}
            <main className={`layout-main ${location.pathname !== '/' ? 'layout-main-with-navbar' : ''}`}>
                <div className="content-wrapper">
                    <Outlet />
                </div>
            </main>

            {/* Pied de page */}
            <Footer />
        </div>
    );
};

export default Layout;
