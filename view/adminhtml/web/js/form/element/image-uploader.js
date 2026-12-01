/**
 * Copyright © Magefan (support@magefan.com). All rights reserved.
 * Please visit Magefan.com for license details (https://magefan.com/end-user-license-agreement).
 */

define([
    'jquery',
    'Magento_Ui/js/form/element/image-uploader'
], function ($, Element) {
    'use strict';

    // one request for all image fields of the form
    var imagesRequest = null;

    return Element.extend({
        defaults: {
            // url of the ready and uploaded images, see \Magefan\ProductLabel\Controller\Adminhtml\Rule\Images
            imagesUrl: '',
            imageGroups: []
        },

        initObservable: function () {
            this._super();
            this.observe('imageGroups');

            return this;
        },

        initialize: function () {
            this._super();
            this.loadImages();

            return this;
        },

        onElementRender: function (fileInput) {
            this.updateImageInPreview();
            this._super(fileInput);
        },

        onUpdate: function () {
            this.updateImageInPreview();
            this._super();
        },

        /**
         * Images uploaded before and ready images of the module, in groups
         */
        loadImages: function () {
            var self = this;

            if (!this.imagesUrl) {
                return;
            }

            if (!imagesRequest) {
                imagesRequest = $.getJSON(this.imagesUrl);
            }

            imagesRequest.done(function (imageGroups) {
                self.imageGroups(imageGroups);
            });
        },

        /**
         * Use the image as the label image, as if it was uploaded
         * @param {Object} image
         */
        selectImage: function (image) {
            this.value([{
                name: image.name,
                url: image.url,
                size: image.size
            }]);
            this.updateImageInPreview();
        },

        /**
         * @param {Object} image
         * @return {Boolean}
         */
        isSelected: function (image) {
            var file = this.value()[0];

            return !!file && file.url === image.url;
        },

        updateImageInPreview() {
            if (typeof LabelHelper === 'undefined') {
                return;
            }

            var self = this,
                section = LabelHelper.getSectionWrapper(self)

            LabelHelper.updateImageInPreview(section);

            setTimeout(function () {
                LabelHelper.updateImageInPreview(section);
            }, 2000)
        }
    });
});
