// Un champ de formulaire avec son étiquette (accessibilité : label relié à l'input)
import { useId } from 'react';

export default function Champ({ label, aide, enfant, ...props }) {
  const id = useId();
  return (
    <div className="champ">
      <label htmlFor={id}>{label}</label>
      {enfant ? enfant(id) : <input id={id} {...props} />}
      {aide && <p className="aide">{aide}</p>}
    </div>
  );
}
