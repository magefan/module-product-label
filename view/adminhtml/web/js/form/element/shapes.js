/**
 * Copyright © Magefan (support@magefan.com). All rights reserved.
 * Please visit Magefan.com for license details (https://magefan.com/end-user-license-agreement).
 */

define([
    'Magento_Ui/js/form/element/abstract',
    'jquery',
    'Magefan_ProductLabel/js/form/element/shapeFormBuilder',
], function (Abstract, $, shapeFormBuilder) {
    'use strict';

    return Abstract.extend({
        defaults: {
            elementTmpl: 'Magefan_ProductLabel/form/element/shapes',
            visible: true,
            // field of the rule data with the label html: text_or_html or pp_text_or_html
            htmlField: 'text_or_html'
        },

        /**
         * @inheritDoc
         * @return {object}
         */
        initialize: function () {
            this._super();
            this.listenFormBuilderChanges();

            return this;
        },

        /**
         * @param data
         * @param event
         */
        selectShape: function (data, event) {
            var el = event.target;

            if (!el.classList.contains('shape-wrapper')) {
                el = el.closest('.shape-wrapper');
            }

            this.setLabelHtml(el.innerHTML.trim().replaceAll('                  ', ''));
            this.buildForm();
            this.showShapeForm();
        },

        addNewProperty: function () {
            var self = this;

            require(['Magento_Ui/js/modal/prompt'], function(prompt) {
                prompt({
                    title: $.mage.__('Enter CSS Property Name'),
                    content: $.mage.__('For eg. color'),
                    actions: {
                        confirm: function(property) {
                            prompt({
                                title: $.mage.__('Enter CSS Property Value'),
                                content: $.mage.__('For eg. #000'),
                                actions: {
                                    confirm: function(value) {
                                        self.getHiddenShapeEl().querySelector('.shape').style.setProperty(property, value);
                                        self.setLabelHtml(self.getHiddenShapeEl().innerHTML);
                                        self.buildForm();
                                    }
                                }
                            });
                        }
                    }
                });
            });
        },

        /**
         * Show only shapes with the tag of the clicked filter button (all for an empty tag)
         * @param data
         * @param event
         */
        filterShapes: function (data, event) {
            var button = event.currentTarget,
                filter = button.dataset.filter,
                wrapper = LabelHelper.getSectionWrapper(this);

            wrapper.querySelectorAll('.shapes-filter button').forEach(function (el) {
                el.classList.toggle('selected', el === button);
            });
            wrapper.querySelectorAll('.shapes .shape-wrapper').forEach(function (el) {
                var tags = ' ' + (el.dataset.tags || '') + ' ';
                el.style.display = !filter || tags.indexOf(' ' + filter + ' ') !== -1 ? '' : 'none';
            });
        },

        goToEditHtmlTab: function () {
            let textOrHtmlTabSelector = '.label-type [data-mf-type="2"]';

            LabelHelper.getSectionWrapper(this).querySelector(textOrHtmlTabSelector).click();
        },

        showShapeForm: function () {
            $(LabelHelper.getSectionWrapper(this)).find('.shapesFormWrapper').show(1000)
        },

        hideShapeForm: function () {
            this.setLabelHtml('');

            $(LabelHelper.getSectionWrapper(this)).find('.shapesFormWrapper').hide(1000)
        },

        /**
         * Label html in the rule data: the Text/HTML editor (Plus) shows the same value
         *
         * @returns {string}
         */
        getLabelHtml: function () {
            return this.source.get('data.' + this.htmlField) || '';
        },

        /**
         * @param {string} html
         */
        setLabelHtml: function (html) {
            this.source.set('data.' + this.htmlField, html);
            LabelHelper.updateHtmlInPreview(LabelHelper.getSectionWrapper(this), html);
        },

        /**
         * The form builder changes the shape in the hidden element
         */
        listenFormBuilderChanges: function () {
            var self = this;

            document.addEventListener('shapeChangedByFormBuilderEl_' + LabelHelper.getSectionName(this.parentName), function () {
                self.setLabelHtml(self.getHiddenShapeEl().innerHTML);
            });
        },

        getHiddenShapeEl: function () {
            return LabelHelper.getSectionWrapper(this).querySelector('.hidden-textarea-content');
        },

        /**
         * After the template is rendered: the hidden shape element is in it
         */
        onRender: function () {
            LabelHelper.updateHtmlInPreview(LabelHelper.getSectionWrapper(this), this.getLabelHtml());
            this.buildForm();
        },

        buildForm:function () {
            let self = this,
                sectionName = LabelHelper.getSectionName(self.parentName);

            shapeFormBuilder.buildForm(sectionName, self.getHiddenShapeEl(), self.getLabelHtml());
        }
    });
});
