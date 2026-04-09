'use strict';

/** ============================ Beam Analysis Data Type ============================ */

/**
 * Beam material specification.
 *
 * @param {String} name         Material name
 * @param {Object} properties   Material properties {EI : 0, GA : 0, ....}
 */
class Material {
    constructor(name, properties) {
        this.name = name;
        this.properties = properties;
    }
}

/**
 *
 * @param {Number} primarySpan          Beam primary span length
 * @param {Number} secondarySpan        Beam secondary span length
 * @param {Material} material           Beam material object
 */
class Beam {
    constructor(primarySpan, secondarySpan, material) {
        this.primarySpan = primarySpan;
        this.secondarySpan = secondarySpan;
        this.material = material;
    }
}

/** ============================ Beam Analysis Class ============================ */

class BeamAnalysis {
    constructor() {
        this.options = {
            condition: 'simply-supported'
        };

        this.analyzer = {
            'simply-supported': new BeamAnalysis.analyzer.simplySupported(),
            'two-span-unequal': new BeamAnalysis.analyzer.twoSpanUnequal()
        };
    }
    /**
     *
     * @param {Beam} beam
     * @param {Number} load
     */
    getDeflection(beam, load, condition) {
        var analyzer = this.analyzer[condition];

        if (analyzer) {
            return {
                beam: beam,
                load: load,
                equation: analyzer.getDeflectionEquation(beam, load)
            };
        } else {
            throw new Error('Invalid condition');
        }
    }
    getBendingMoment(beam, load, condition) {
        var analyzer = this.analyzer[condition];

        if (analyzer) {
            return {
                beam: beam,
                load: load,
                equation: analyzer.getBendingMomentEquation(beam, load)
            };
        } else {
            throw new Error('Invalid condition');
        }
    }
    getShearForce(beam, load, condition) {
        var analyzer = this.analyzer[condition];

        if (analyzer) {
            return {
                beam: beam,
                load: load,
                equation: analyzer.getShearForceEquation(beam, load)
            };
        } else {
            throw new Error('Invalid condition');
        }
    }
}




/** ============================ Beam Analysis Analyzer ============================ */

/**
 * Available analyzers for different conditions
 */
BeamAnalysis.analyzer = {};

/**
 * Calculate deflection, bending stress and shear stress for a simply supported beam
 *
 * @param {Beam}   beam   The beam object
 * @param {Number}  load    The applied load
 */
BeamAnalysis.analyzer.simplySupported = class {
    constructor(beam, load) {
        this.beam = beam;
        this.load = load;
    }
    getDeflectionEquation(beam, load) {
        var L = beam.primarySpan;
        var w = load;
        var EI = beam.material.properties.EI;
        var j2 = beam.j2 || 1;

        return function (x) {
            // Formula: delta = -(w * x * (L^3 - 2*L*x^2 + x^3)) / (24 * EI)
            // Task 2: multiply by j2
            var deflection = - (1e12 * w * x * (Math.pow(L, 3) - 2 * L * Math.pow(x, 2) + Math.pow(x, 3))) / (24 * EI);
            return {
                x: x,
                y: deflection * j2
            };
        };
    }
    getBendingMomentEquation(beam, load) {
        var L = beam.primarySpan;
        var w = load;
        return function (x) {
            // Formula: M = (w * x * (L - x)) / 2
            // Task 2: reverse diagram by multiplying by -1
            var moment = (w * x * (L - x)) / 2;
            return {
                x: x,
                y: moment * -1
            };
        };
    }
    getShearForceEquation(beam, load) {
        var L = beam.primarySpan;
        var w = load;
        return function (x) {
            // Formula: V = w*L/2 - w*x
            var shear = (w * L) / 2 - (w * x);
            return {
                x: x,
                y: shear
            };
        };
    }
};



/**
 * Calculate deflection, bending stress and shear stress for a beam with two spans of equal condition
 *
 * @param {Beam}   beam   The beam object
 * @param {Number}  load    The applied load
 */
BeamAnalysis.analyzer.twoSpanUnequal = class {
    constructor(beam, load) {
        this.beam = beam;
        this.load = load;
    }
    getDeflectionEquation(beam, load) {
        var L1 = beam.primarySpan;
        var L2 = beam.secondarySpan;
        var w = load;
        var EI = beam.material.properties.EI;
        var j2 = beam.j2 || 1;

        // Using Three-Moment Equation for MB (moment at middle support)
        // 0*L1 + 2*MB*(L1 + L2) + 0*L2 = -w*L1^3/4 - w*L2^3/4
        var MB = - (w * (Math.pow(L1, 3) + Math.pow(L2, 3))) / (8 * (L1 + L2));
        var R1 = (w * L1) / 2 + (MB / L1);
        var R2 = w * (L1 + L2) - ( (w * L1 / 2 + MB/L1) + (w * L2 / 2 + MB/L2) );

        var C1 = (w * Math.pow(L1, 3)) / 24 - (R1 * Math.pow(L1, 2)) / 6;

        return function (x) {
            var EI_delta;
            if (x <= L1) {
                // Span 1
                EI_delta = (R1 * Math.pow(x, 3)) / 6 - (w * Math.pow(x, 4)) / 24 + C1 * x;
            } else {
                // Span 2
                var x2 = x - L1;
                EI_delta = (R1 * Math.pow(x, 3)) / 6 + (R2 * Math.pow(x2, 3)) / 6 - (w * Math.pow(x, 4)) / 24 + C1 * x;
            }
            // Task 2: multiply by j2
            return {
                x: x,
                y: ((EI_delta * 1e12) / EI) * j2
            };
        };
    }
    getBendingMomentEquation(beam, load) {
        var L1 = beam.primarySpan;
        var w = load;
        var MB = - (w * (Math.pow(L1, 3) + Math.pow(beam.secondarySpan, 3))) / (8 * (L1 + beam.secondarySpan));
        var R1 = (w * L1) / 2 + (MB / L1);
        var R2 = w * (L1 + beam.secondarySpan) - ( (w * L1 / 2 + MB/L1) + (w * beam.secondarySpan / 2 + MB/beam.secondarySpan) );

        return function (x) {
            var moment;
            if (x <= L1) {
                moment = R1 * x - (w * Math.pow(x, 2)) / 2;
            } else {
                moment = R1 * x + R2 * (x - L1) - (w * Math.pow(x, 2)) / 2;
            }
            // Task 2: reverse diagram by multiplying by -1
            return {
                x: x,
                y: moment * -1
            };
        };
    }
    getShearForceEquation(beam, load) {
        var L1 = beam.primarySpan;
        var w = load;
        var MB = - (w * (Math.pow(L1, 3) + Math.pow(beam.secondarySpan, 3))) / (8 * (L1 + beam.secondarySpan));
        var R1 = (w * L1) / 2 + (MB / L1);
        var R2 = w * (L1 + beam.secondarySpan) - ( (w * L1 / 2 + MB/L1) + (w * beam.secondarySpan / 2 + MB/beam.secondarySpan) );

        return function (x) {
            var shear;
            if (x <= L1) {
                shear = R1 - w * x;
            } else {
                shear = R1 + R2 - w * x;
            }
            return {
                x: x,
                y: shear
            };
        };
    }
};

