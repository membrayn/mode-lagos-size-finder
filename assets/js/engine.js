/**
 * Size Finder sizing engine. Pure functions, no DOM. Used by the storefront
 * popup and the admin test panel, and unit-tested in Node.
 */
(function (root, factory) {
	if (typeof module === 'object' && module.exports) {
		module.exports = factory();
	} else {
		root.SFWEngine = factory();
	}
})(typeof self !== 'undefined' ? self : this, function () {
	'use strict';

	function num(v) {
		if (v === null || v === undefined || v === '') {
			return null;
		}
		var n = parseFloat(String(v).replace(',', '.'));
		return isNaN(n) ? null : n;
	}

	function bmi(heightCm, weightKg) {
		var m = heightCm / 100;
		return weightKg / (m * m);
	}

	// bands: [[bmiUpperBound, size], ...] sorted ascending. Last band catches the rest.
	function bandSize(bands, value) {
		if (!bands || !bands.length) {
			return null;
		}
		for (var i = 0; i < bands.length; i++) {
			if (value < bands[i][0]) {
				return bands[i][1];
			}
		}
		return bands[bands.length - 1][1];
	}

	// rules: [[minAge, offset], ...] ascending. The highest matching row applies.
	function ageOffset(rules, age) {
		var off = 0;
		(rules || []).forEach(function (r) {
			if (age >= r[0]) {
				off = r[1];
			}
		});
		return off;
	}

	function pick(map, key) {
		var v = map && map[key];
		return typeof v === 'number' ? v : 0;
	}

	/**
	 * answers: { h: cm, w: kg, a: years, s: shoulders, b: stomach, f: fit }
	 * Returns the ideal (unsnapped) primary and secondary sizes.
	 */
	function recommend(rule, answers) {
		if (rule.estimate === 'foot') {
			// Footwear: foot length in cm plus a little room. No other answers are needed.
			var ft = num(answers.ft);
			if (ft === null || ft <= 0) {
				return null;
			}
			return { primary: ft + (rule.foot && rule.foot.ease ? rule.foot.ease : 0), secondary: null, bmi: null };
		}
		var b = bmi(answers.h, answers.w);
		var base;
		if (rule.estimate === 'chest' && rule.chest) {
			// Garment chest (inches) = estimated body chest + ease. Body chest grows with BMI and a little with height.
			var c = rule.chest;
			base = c.base + c.bmi * b + c.height * (answers.h - 173) + c.ease;
		} else {
			base = bandSize(rule.bands, b);
		}
		if (base === null) {
			return null;
		}
		var primary =
			base +
			ageOffset(rule.age_rules, answers.a) +
			pick(rule.stomach, answers.b) +
			(rule.ask_shoulders ? pick(rule.shoulders, answers.s) : 0) +
			pick(rule.fit, answers.f);

		var secondary = null;
		if (rule.secondary_key && rule.length_pct > 0) {
			secondary = (answers.h * (rule.length_pct / 100)) / 2.54;
		}
		return { primary: primary, secondary: secondary, bmi: b };
	}

	// Nearest value in a plain list; ties go to the larger value.
	function nearestInList(list, n) {
		var best = null;
		(list || []).forEach(function (v) {
			if (best === null) {
				best = v;
				return;
			}
			var d = Math.abs(v - n);
			var bd = Math.abs(best - n);
			if (d < bd || (d === bd && v > best)) {
				best = v;
			}
		});
		return best;
	}

	/**
	 * variations: [{ id, attrs: { pa_waist: '32', pa_length: '40' }, in_stock: bool }]
	 * target: { primary: number, secondary: number|null }
	 * Returns { ideal, best, outOfStock }.
	 *  - ideal: closest variation regardless of stock
	 *  - best: closest variation that is in stock (null if none)
	 *  - outOfStock: true when ideal is not available but best is offered instead
	 */
	/* ---- letter sizes (S, M, L, XL...) ---- */

	function squash(v) {
		return String(v === undefined || v === null ? '' : v).toLowerCase().replace(/[^a-z0-9]/g, '');
	}

	function isLetterMode(rule) {
		return !!rule && rule.size_mode === 'letter' && !!rule.letters && rule.letters.length > 0;
	}

	/** Position of a size text (slug or label) on the letter ladder, or -1. */
	function letterIndex(rows, text) {
		var t = squash(text);
		if (!t) {
			return -1;
		}
		for (var i = 0; i < rows.length; i++) {
			if (squash(rows[i][1]) === t || squash(rows[i][2]) === t) {
				return i;
			}
		}
		return -1;
	}

	/** {short, long} for a variation attribute value in letter mode. */
	function letterOf(rule, raw, label) {
		var i = letterIndex(rule.letters, raw);
		if (i < 0) {
			i = letterIndex(rule.letters, label);
		}
		return i < 0 ? null : { short: rule.letters[i][1], long: rule.letters[i][2] || rule.letters[i][1] };
	}

	function snapLetters(variations, target, rule, labels) {
		var rows = rule.letters;
		var want = -1;
		for (var i = 0; i < rows.length; i++) {
			if (target.primary <= rows[i][0]) {
				want = i;
				break;
			}
		}
		if (want < 0) {
			want = rows.length - 1;
		}
		var pk = rule.primary_key;
		function pickFrom(list) {
			var out = [];
			list.forEach(function (v) {
				var raw = v.attrs && v.attrs[pk];
				var lab = labels && labels[pk] ? labels[pk][raw] : undefined;
				var idx = letterIndex(rows, raw);
				if (idx < 0) {
					idx = letterIndex(rows, lab);
				}
				if (idx >= 0) {
					out.push({ v: v, idx: idx, d: Math.abs(idx - want) });
				}
			});
			out.sort(function (a, b) {
				return a.d - b.d || b.idx - a.idx;
			});
			return out.length ? out[0].v : null;
		}
		var all = variations || [];
		var ideal = pickFrom(all);
		var best = pickFrom(all.filter(function (v) {
			return v.in_stock;
		}));
		return { ideal: ideal, best: best, outOfStock: !!ideal && !ideal.in_stock && !!best, wanted: rows[want] };
	}

	function snap(variations, target, rule, labels) {
		if (isLetterMode(rule)) {
			return snapLetters(variations, target, rule, labels);
		}
		var pk = rule.primary_key;
		var sk = rule.secondary_key;
		var useSecondary = !!sk && target.secondary !== null && target.secondary !== undefined;

		function scored(list) {
			var out = [];
			list.forEach(function (v) {
				var p = num(v.attrs && v.attrs[pk]);
				if (p === null) {
					return;
				}
				var d = Math.abs(p - target.primary) * 10;
				var s = null;
				if (useSecondary) {
					s = num(v.attrs[sk]);
					if (s === null) {
						return;
					}
					d += Math.abs(s - target.secondary);
				}
				out.push({ v: v, d: d, p: p, s: s });
			});
			out.sort(function (a, b) {
				if (a.d !== b.d) {
					return a.d - b.d;
				}
				if (a.p !== b.p) {
					return b.p - a.p;
				}
				return (b.s || 0) - (a.s || 0);
			});
			return out.length ? out[0].v : null;
		}

		var all = variations || [];
		var ideal = scored(all);
		var best = scored(
			all.filter(function (v) {
				return v.in_stock;
			})
		);
		return {
			ideal: ideal,
			best: best,
			outOfStock: !!ideal && !ideal.in_stock && !!best
		};
	}

	/**
	 * "Between sizes": when the target sits close to the edge of the chosen size, offer the neighbour on
	 * that side. Returns { alt, dir } (dir 'up' = roomier, 'down' = snugger) or null. Only in-stock alternatives.
	 * margin: letter mode, in primary units (default 0.5); numeric mode, share of the gap to the next size (default 0.35).
	 */
	function between(variations, target, rule, labels, chosen) {
		if (!chosen || !target) {
			return null;
		}
		var pk = rule.primary_key;
		var stock = (variations || []).filter(function (v) {
			return v.in_stock;
		});
		if (isLetterMode(rule)) {
			var rows = rule.letters;
			var L = (labels && labels[pk]) || {};
			function idxOf(v) {
				var raw = v.attrs && v.attrs[pk];
				var i = letterIndex(rows, raw);
				return i < 0 ? letterIndex(rows, L[raw]) : i;
			}
			var ci = idxOf(chosen);
			if (ci < 0) {
				return null;
			}
			var m = rule.between_margin > 0 ? rule.between_margin : 0.5;
			var dir = null;
			if (ci + 1 < rows.length && rows[ci][0] - target.primary <= m && target.primary <= rows[ci][0]) {
				dir = 'up';
			} else if (ci > 0 && target.primary - rows[ci - 1][0] <= m && target.primary > rows[ci - 1][0]) {
				dir = 'down';
			}
			if (!dir) {
				return null;
			}
			var want = ci + (dir === 'up' ? 1 : -1);
			for (var k = 0; k < stock.length; k++) {
				if (idxOf(stock[k]) === want) {
					return { alt: stock[k], dir: dir };
				}
			}
			return null;
		}
		var cp = num(chosen.attrs && chosen.attrs[pk]);
		if (cp === null) {
			return null;
		}
		var sk = rule.secondary_key;
		var same = stock.filter(function (v) {
			return !sk || String(v.attrs[sk]) === String(chosen.attrs[sk]);
		});
		var up = null;
		var down = null;
		same.forEach(function (v) {
			var p = num(v.attrs[pk]);
			if (p === null) {
				return;
			}
			if (p > cp && (up === null || p < num(up.attrs[pk]))) {
				up = v;
			}
			if (p < cp && (down === null || p > num(down.attrs[pk]))) {
				down = v;
			}
		});
		var mf = rule.between_margin > 0 && rule.between_margin < 1 ? rule.between_margin : 0.35;
		if (target.primary > cp && up && (target.primary - cp) / (num(up.attrs[pk]) - cp) >= mf) {
			return { alt: up, dir: 'up' };
		}
		if (target.primary < cp && down && (cp - target.primary) / (cp - num(down.attrs[pk])) >= mf) {
			return { alt: down, dir: 'down' };
		}
		return null;
	}

	/**
	 * Letter size for a numeric main size. rows: [[limit, short, long], ...] sorted
	 * ascending; first row whose limit >= value wins, the last row catches the rest.
	 */
	function letterFor(rows, value) {
		var v = num(value);
		if (!rows || !rows.length || v === null) {
			return null;
		}
		for (var i = 0; i < rows.length; i++) {
			if (v <= rows[i][0]) {
				return { short: rows[i][1], long: rows[i][2] || rows[i][1] };
			}
		}
		var l = rows[rows.length - 1];
		return { short: l[1], long: l[2] || l[1] };
	}

	return {
		between: between,
		letterFor: letterFor,
		isLetterMode: isLetterMode,
		letterIndex: letterIndex,
		letterOf: letterOf,
		num: num,
		bmi: bmi,
		bandSize: bandSize,
		ageOffset: ageOffset,
		recommend: recommend,
		nearestInList: nearestInList,
		snap: snap
	};
});
