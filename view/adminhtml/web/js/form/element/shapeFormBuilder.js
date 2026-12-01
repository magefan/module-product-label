/**
 * Copyright © Magefan (support@magefan.com). All rights reserved.
 * Please visit Magefan.com for license details (https://magefan.com/end-user-license-agreement).
 */

define([
    'jquery',
    'mage/translate'
], function ($) {
    'use strict';

    return {
        // Icons of the new shapes: names of the --mfpl-i-* variables of shapes.css (loaded on the page by the layout)
        getIcons: function () {
            if (!this.icons) {
                this.icons = [];
                Array.prototype.forEach.call(document.styleSheets, function (sheet) {
                    let rules;
                    try {
                        rules = sheet.cssRules;
                    } catch (e) {
                        return; // a stylesheet from another domain
                    }
                    Array.prototype.forEach.call(rules || [], function (rule) {
                        for (let i = 0; rule.style && i < rule.style.length; i++) {
                            const name = rule.style[i].indexOf('--mfpl-i-') === 0 ? rule.style[i].substring(9) : '';
                            if (name && this.icons.indexOf(name) === -1) {
                                this.icons.push(name);
                            }
                        }
                    }, this);
                }, this);
            }

            return this.icons;
        },

        // Icon positions: CSS variable => label. Shapes that use their own :before have no top icon.
        iconPositions: {'--mfpl-icon': 'Left', '--mfpl-icon-right': 'Right', '--mfpl-icon-top': 'Top'},
        noTopIconShapes: ['mfpl-tag', 'mfpl-stock', 'mfpl-corner', 'mfpl-ribbon'],

        // Fields always shown for the new ("mfpl") shapes, in this order. Any other inline property is shown after them.
        mfplFields: {
            '--mfpl-bg': {label: 'Background', color: true},
            '--mfpl-bg2': {label: 'Gradient Color', color: true, shape: 'mfpl-gradient'},
            'color': {label: 'Text Color', color: true},
            '--mfpl-scale': {label: 'Size', options: ['0.75', '0.9', '1.15', '1.3', '1.5', '2'], empty: '1'},
            'text-transform': {label: 'Text Case', options: ['none', 'uppercase', 'capitalize'], empty: 'Default'},
            'animation-name': {label: 'Animation', options: {'mfpl-beat': 'Pulse', 'mfpl-bounce': 'Bounce', 'mfpl-wiggle': 'Wiggle', 'mfpl-glow': 'Glow'}},
            'border-radius': {label: 'Corner Radius', placeholder: '0, 4px, 999px'},
            'transform': {label: 'Transform', placeholder: 'rotate(-8deg)'},
            'box-shadow': {label: 'Shadow', placeholder: '0 2px 6px rgba(0,0,0,.3)'}
        },

        // Function to dynamically build the form based on CSS properties
        buildForm: function(sectionName, hiddenShapeEl, value) {
            hiddenShapeEl.innerHTML = value;
            var sectionField = hiddenShapeEl.closest('.fieldset-wrapper [data-level="0"]'),
                shapeEl = hiddenShapeEl.querySelector('.shape');

            if (!shapeEl) {
                $(sectionField).find('.shapesFormWrapper').hide()
                return;
            }

            var self = this,
                properties = self.getCSSProperties(shapeEl),
                isMfpl = shapeEl.classList.contains('mfpl'),
                fields = {};

            if (isMfpl) {
                for (let prop in self.mfplFields) {
                    if (!self.mfplFields[prop].shape || shapeEl.classList.contains(self.mfplFields[prop].shape)) {
                        fields[prop] = self.mfplFields[prop];
                    }
                }
                properties = Object.assign(Object.fromEntries(Object.keys(fields).map(function (prop) {
                    return [prop, ''];
                })), properties);
            }

            const form = sectionField.querySelector('.cssForm');

            // Remove all child elements of the form
            while (form.firstChild) {
                form.removeChild(form.firstChild);
            }

            if (isMfpl) {
                form.appendChild(self.createIconField(sectionName, shapeEl));
                Object.keys(self.iconPositions).forEach(function (prop) {
                    delete properties[prop];
                });
            }

            // Loop through properties and create form fields
            for (let prop in properties) {
                const field = fields[prop] || {},
                    isColor = field.color || ['background', 'color', 'background-color', '--mfpl-bg', '--mfpl-bg2'].includes(prop),
                    options = field.options;

                const propertyWrapper = document.createElement('div');
                propertyWrapper.classList.add('propertyWrapper');

                const label = document.createElement('label');
                label.setAttribute('for', prop);
                label.textContent = field.label ? $.mage.__(field.label) : prop + ':';
                if (field.label) {
                    const propName = document.createElement('span');
                    propName.classList.add('prop-name');
                    propName.textContent = prop;
                    label.appendChild(propName);
                }

                const input = document.createElement(options ? 'select' : 'input');
                if (options) {
                    // options: list of values or {value: label}
                    const optionLabels = Array.isArray(options) ? {} : options;
                    [''].concat(Array.isArray(options) ? options : Object.keys(options)).forEach(function (name) {
                        const option = document.createElement('option');
                        option.value = name;
                        option.textContent = name ? $.mage.__(optionLabels[name] || name) : $.mage.__(field.empty || 'None');
                        input.appendChild(option);
                    });
                } else {
                    input.setAttribute('type', 'text');
                    if (field.placeholder) {
                        input.setAttribute('placeholder', $.mage.__('e.g.') + ' ' + field.placeholder);
                    }
                }
                input.setAttribute('id', prop);
                input.setAttribute('name', prop);
                input.value = properties[prop];

                propertyWrapper.appendChild(label);
                propertyWrapper.appendChild(input);

                input.addEventListener('input', function(event) {
                    /* setProperty works for CSS variables (--mfpl-bg) as well, an empty value removes the property */
                    shapeEl.style.setProperty(event.target.name, event.target.value);
                    self.triggerShapeChange(sectionName);
                });

                if (isMfpl || isColor) {
                    form.appendChild(propertyWrapper);
                } else {
                    form.prepend(propertyWrapper);
                }

                if (isColor) {
                    // after appending, so the computed color is available
                    self.assignColorPickerToElement(sectionName, shapeEl, input);
                }
            }

            let shapeText = sectionField.querySelector('#shape-text');
            let shapeContentEl = shapeEl.querySelector('.sp-content')

            shapeText.value = shapeContentEl.innerHTML;
            shapeText.addEventListener('input', function(event) {
                shapeContentEl.innerHTML = event.target.value;
                self.triggerShapeChange(sectionName);
            });

            self.triggerShapeChange(sectionName);
        },

        // Function to parse CSS and extract relevant properties
        getCSSProperties: function(el) {
            const cssProperties = {};
            let cssString = el.getAttribute('style') || '';
            const propertiesArray = cssString.split(';');

            for (let property of propertiesArray) {
                const [propertyName, propertyValue] = property.split(':').map(item => item.trim());

                if (propertyName) {
                    cssProperties[propertyName] = propertyValue;
                }
            }

            return cssProperties;
        },

        assignColorPickerToElement: function (sectionName, shapeEl, input) {
            var self = this;

            require(['jquery/colorpicker/js/colorpicker'], function () {
                var el = $(input);
                self.paintColorInput(input);

                el.ColorPicker({
                    layout: 'hex',
                    onChange: function (hsb, hex, rgb) {
                        el.val('#' + hex);
                        self.paintColorInput(input);
                        shapeEl.style.setProperty(el.attr('name'), '#' + hex);
                        self.triggerShapeChange(sectionName);
                    },
                }).keyup(function() {
                    var value = el.val();
                    $(this).ColorPickerSetColor(value.replace(/^#/, ''));
                    self.paintColorInput(input);
                    shapeEl.style.setProperty(el.attr('name'), /^[0-9a-f]{3,8}$/i.test(value) ? '#' + value : value);
                    self.triggerShapeChange(sectionName);
                });
            });
        },

        // Icons: position tabs (each shows its current icon) and one set of icon buttons for the active position
        createIconField: function (sectionName, shapeEl) {
            const self = this,
                wrapper = document.createElement('div'),
                tabs = document.createElement('div'),
                picker = document.createElement('div'),
                label = document.createElement('label'),
                positions = Object.keys(self.iconPositions).filter(function (prop) {
                    return prop !== '--mfpl-icon-top' || !self.noTopIconShapes.some(function (cls) {
                        return shapeEl.classList.contains(cls);
                    });
                });
            let active = positions.find(function (prop) {
                return shapeEl.style.getPropertyValue(prop);
            }) || positions[0];

            wrapper.classList.add('propertyWrapper', 'icons-wrapper');
            tabs.classList.add('icon-positions');
            picker.classList.add('icon-picker');
            label.textContent = $.mage.__('Icons');
            wrapper.append(label, tabs, picker);

            function setIcon(button, value) {
                button.classList.toggle('no-icon', !value);
                button.style.setProperty('--icon', value || '');
            }

            function render() {
                tabs.querySelectorAll('button').forEach(function (tab) {
                    tab.classList.toggle('selected', tab.dataset.prop === active);
                    setIcon(tab.querySelector('i'), shapeEl.style.getPropertyValue(tab.dataset.prop).trim());
                });
                picker.querySelectorAll('button').forEach(function (button) {
                    button.classList.toggle('selected', button.dataset.value === shapeEl.style.getPropertyValue(active).trim());
                });
            }

            positions.forEach(function (prop) {
                const tab = document.createElement('button');
                tab.setAttribute('type', 'button');
                tab.dataset.prop = prop;
                tab.append(document.createElement('i'), $.mage.__(self.iconPositions[prop]));
                tab.addEventListener('click', function () {
                    active = prop;
                    render();
                });
                tabs.appendChild(tab);
            });

            [''].concat(self.getIcons()).forEach(function (name) {
                const value = name ? 'var(--mfpl-i-' + name + ')' : '',
                    button = document.createElement('button');

                button.setAttribute('type', 'button');
                button.setAttribute('title', name || $.mage.__('No icon'));
                button.dataset.value = value;
                setIcon(button, value);
                button.addEventListener('click', function () {
                    // an empty value removes the property
                    shapeEl.style.setProperty(active, value);
                    render();
                    self.triggerShapeChange(sectionName);
                });
                picker.appendChild(button);
            });

            render();

            return wrapper;
        },

        // Show the color as the input background, with readable text on it
        paintColorInput: function (input) {
            var value = input.value.trim();

            input.style.backgroundColor = '';
            input.style.color = '';
            if (!value) {
                return;
            }
            input.style.backgroundColor = /^[0-9a-f]{3,8}$/i.test(value) ? '#' + value : value;

            var rgb = getComputedStyle(input).backgroundColor.match(/\d+(\.\d+)?/g);
            if (rgb && (rgb.length < 4 || parseFloat(rgb[3]) > 0.5)) {
                input.style.color = (0.299 * rgb[0] + 0.587 * rgb[1] + 0.114 * rgb[2]) > 150 ? '#000' : '#fff';
            }
        },

        triggerShapeChange:function (sectionName) {
            document.dispatchEvent(new Event('shapeChangedByFormBuilderEl_' + sectionName, {bubbles: false}));
        }
    };
});
