import React from 'react';

export interface AuthBrandBlockProps {
  logoUrl: string;
}

export const AuthBrandBlock: React.FC<AuthBrandBlockProps> = ({ logoUrl }) => (
  <>
    <div className="bsh-cine-logo-ring">
      <div className="bsh-cine-logo-crop">
        <img
          src={logoUrl}
          alt="Balarus Spares House"
          className="bsh-cine-logo-img"
          draggable={false}
        />
      </div>
    </div>

    <h1 className="bsh-cine-brand">BALARUS SPARES HOUSE</h1>

    <div className="bsh-cine-tagline-block">
      <div className="bsh-cine-divider" aria-hidden="true">
        <span className="bsh-cine-div-line" />
        <span className="bsh-cine-div-diamond">&#9670;</span>
        <span className="bsh-cine-div-line" />
      </div>
      <p className="bsh-cine-tagline">SINCE 1996 &bull; TRACTOR &amp; SPARE PARTS</p>
    </div>
  </>
);

export default AuthBrandBlock;
