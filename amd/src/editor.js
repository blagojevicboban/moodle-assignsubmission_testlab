// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * TestLab assignment submission editor and runnable read-only viewer.
 *
 * @module     assignsubmission_testlab/editor
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {mount as mountJest} from 'filter_testlab/jest/widget';
import {mount as mountDesign} from 'filter_testlab/design/widget';
import {mount as mountDocument} from 'filter_testlab/doc/widget';
import {parseConfig} from 'filter_testlab/schema';
import {presetById} from 'filter_testlab/presets';

/**
 * Resolve TestLab configuration from custom JSON or preset id.
 *
 * @param {string} presetId
 * @param {string} scenarioJson
 * @returns {Object|null}
 */
const resolveConfig = (presetId, scenarioJson) => {
    if (scenarioJson) {
        const parsed = parseConfig(scenarioJson);
        if (parsed && parsed.config) {
            return parsed.config;
        }
    }
    return presetById(presetId || 'design-discount') || presetById('design-discount');
};

/**
 * Parse saved TestLab answer JSON.
 *
 * @param {string} raw
 * @returns {Object}
 */
const parseSaved = (raw) => {
    if (!raw) {
        return {};
    }
    try {
        const obj = JSON.parse(raw);
        return obj && typeof obj === 'object' ? obj : {};
    } catch (e) {
        return {};
    }
};

/**
 * Mount the matching TestLab widget for a given config.
 *
 * @param {HTMLElement} host
 * @param {Object} cfg
 * @param {Object} saved
 * @param {boolean} readOnly
 * @param {boolean} canCheck
 * @param {Function|null} onChange
 */
const mountWidget = async(host, cfg, saved, readOnly, canCheck, onChange) => {
    if (cfg.module === 'document') {
        await mountDocument(host, cfg, {
            spec: (cfg.task || {}).spec,
            answer: saved,
            readOnly,
            canCheck,
            onChange,
        });
    } else if (cfg.module === 'design' || cfg.module === 'coverage') {
        await mountDesign(host, cfg, {
            spec: (cfg.task || {}).spec,
            answer: saved,
            readOnly,
            canCheck,
            onChange,
        });
    } else {
        await mountJest(host, cfg, {
            files: saved,
            readOnly,
            onChange,
        });
    }
};

/**
 * Mount the interactive TestLab workspace inside the submission form.
 *
 * @param {string} hostId
 * @param {string} fieldName
 * @param {string} presetId
 * @param {string} scenarioJson
 * @param {boolean} canCheck
 */
export const initEditor = async(hostId, fieldName, presetId = 'design-discount', scenarioJson = '', canCheck = true) => {
    const host = document.getElementById(hostId);
    const input = document.querySelector(`input[name="${fieldName}"]`);
    if (!host || !input) {
        return;
    }
    const cfg = resolveConfig(presetId, scenarioJson);
    if (!cfg) {
        return;
    }
    const saved = parseSaved(input.value);
    await mountWidget(host, cfg, saved, false, Boolean(canCheck), (value) => {
        input.value = JSON.stringify(value);
    });
};

/**
 * Mount the read-only TestLab viewer for grading and review.
 *
 * @param {string} hostId
 * @param {string} payload
 * @param {string} presetId
 * @param {string} scenarioJson
 */
export const initViewer = async(hostId, payload, presetId = 'design-discount', scenarioJson = '') => {
    const host = document.getElementById(hostId);
    if (!host || !payload) {
        return;
    }
    const cfg = resolveConfig(presetId, scenarioJson);
    if (!cfg) {
        return;
    }
    await mountWidget(host, cfg, parseSaved(payload), true, false, null);
};
