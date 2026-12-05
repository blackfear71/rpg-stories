import { useTranslation } from 'react-i18next';

import { Button, Form } from 'react-bootstrap';
import { FaMinus, FaPlus } from 'react-icons/fa6';

import { REGEX_DIGITS_ONLY, REGEX_SIGNED_DIGITS } from '../../../utils/helpers/regexHelper';

import './IncrementInput.css';

/**
 * Saisie incrément
 */
const IncrementInput = ({ title, icon, name, value, min = 0, max = Infinity, onChange, error, required = false }) => {
    // Traductions
    const { t } = useTranslation();

    /**
     * Borne une valeur entre min et max
     * @param {*} number Valeur à borner
     */
    const clamp = (number) => Math.min(max, Math.max(min, number));

    /**
     * Incrémente ou décrémente la valeur
     * @param {*} step Incrément (positif ou négatif)
     */
    const handleStep = (step) => {
        onChange(clamp((Number.parseInt(value) || 0) + step));
    };

    /**
     * Saisie manuelle : n'accepte que les chiffres (et le signe si min < 0), puis borne la valeur
     * @param {*} e Evènement
     */
    const handleChange = (e) => {
        const input = e.target.value;
        const regex = min < 0 ? REGEX_SIGNED_DIGITS : REGEX_DIGITS_ONLY;

        if (regex.test(input)) {
            // Saisie incomplète (champ vide ou signe seul) conservée telle quelle
            onChange(input === '' || input === '-' ? input : clamp(Number(input)));
        }
    };

    /**
     * Remet à 0 une saisie incomplète à la sortie du champ
     */
    const handleBlur = () => {
        (value === '' || value === '-') && onChange(0);
    };

    return (
        <div className="d-flex flex-column gap-1">
            {/* Titre */}
            {title && (
                <div className="input-title">
                    {title}
                    {required && <span className="required-star">*</span>}
                </div>
            )}

            {/* Saisie */}
            <div className="d-flex align-items-center gap-2">
                {/* Icône */}
                {icon && <div className="input-icon">{icon}</div>}

                {/* Saisie */}
                <Form.Group className="w-100" controlId={name}>
                    <Form.Label className="visually-hidden">{title ?? name}</Form.Label>

                    <div className="d-flex align-items-center gap-2">
                        <Button
                            variant="outline-icon-action"
                            className="d-flex align-items-center justify-content-center increment-input-button"
                            onClick={() => handleStep(-1)}
                        >
                            <FaMinus size={12} />
                        </Button>

                        <Form.Control
                            type="text"
                            inputMode="numeric"
                            name={name}
                            value={value ?? 0}
                            onChange={handleChange}
                            onFocus={(e) => e.target.select()}
                            onBlur={handleBlur}
                            isInvalid={!!error}
                            className="increment-input-value"
                        />

                        <Button
                            variant="outline-icon-action"
                            className="d-flex align-items-center justify-content-center increment-input-button"
                            onClick={() => handleStep(1)}
                        >
                            <FaPlus size={12} />
                        </Button>
                    </div>

                    {error && <div className="invalid-feedback d-block">{t(error)}</div>}
                </Form.Group>
            </div>
        </div>
    );
};

export default IncrementInput;
