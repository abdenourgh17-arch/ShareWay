// La "signature" visuelle de ShareWay : départ et arrivée reliés par une ligne de route
export default function Itineraire({ depart, arrivee, taille = 'normal' }) {
  return (
    <div className={`itineraire itineraire-${taille}`}>
      <span className="point" aria-hidden="true" />
      <span className="ville">{depart}</span>
      <span className="route" aria-hidden="true" />
      <span className="point point-arrivee" aria-hidden="true" />
      <span className="ville">{arrivee}</span>
      <span className="sr-only">{`de ${depart} à ${arrivee}`}</span>
    </div>
  );
}
