define([
    'uiComponent',
    'jquery',
    'ko'
], function (Component, $, ko) {
    return Component.extend({
        initialize: function () {
            this._super();

            // Observables
            this.rating = ko.observable('');
            this.comment = ko.observable('');
            this.commentLength = ko.computed(() => this.comment().length);
            this.commentValid = ko.computed(() => this.commentLength() >= 50);
            this.commentError = ko.observable(false);
            this.feedbackSubmitted = ko.observable(false);
            this.isFormValid = ko.computed(() => this.rating() && this.commentValid());
            this.feedbackList = ko.observableArray([]);
            this.imageFile = null;
            this.imageSizeError = ko.observable(''); 
            this.currentPage = ko.observable(1);
            this.totalPages = ko.observable(1);
            this.canShowPrevious = ko.computed(() => this.currentPage() > 1);
            this.canShowNext = ko.computed(() => this.currentPage() < this.totalPages());

            // Load existing feedbacks 
            this.loadFeedbacks();
        },

        //Executed upon input image file change in the form
        onFileChange: function (data, e) {
            const file = e.target.files[0];
            this.imageSizeError(''); 

            if (file && file.size > 1024 * 1024) { // 1 MB check
                this.imageSizeError('Image size exceeds 1 MB. Please upload a smaller image.');
                this.imageFile = null;
                $('#image').val(''); 
            } else {
                this.imageFile = file;
            }
        },

        submitFeedback: function () {
            this.commentError(false);
            this.feedbackSubmitted(false);
            if (this.imageSizeError()) {
                return;
            }
            if (!this.commentValid()) {
                this.commentError(true);
                return;
            }

            // Prepare form data object to send files and text
            const formData = new FormData();
            formData.append('rating', this.rating());
            formData.append('comment', this.comment());
            formData.append('product_id', this.productId);
            if (this.imageFile) {
                formData.append('image', this.imageFile);
            }

            //Ajax POST request to the submit controller
            $.ajax({
                url: this.submitUrl,
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                showLoader: true,
                success: (response) => {
                    if (response.success) {
                        this.feedbackSubmitted(true);
                        this.clearForm();
                        this.loadFeedbacks(); 
                    } else {
                        alert(response.message || 'Error submitting feedback.');
                    }
                },
                error: () => {
                    alert('Submission failed. Please try again.');
                }
            });
        },
        
        //Reset form fields
        clearForm: function () {
            this.rating('');
            this.comment('');
            this.imageFile = null;
            $('#image').val('');
            this.imageSizeError('');
        },

         // Pagination functions
         nextPage: function () {
            if (this.canShowNext()) {
                this.currentPage(this.currentPage() + 1);
                this.loadFeedbacks();
            }
        },
        prevPage: function () {
            if (this.canShowPrevious()) {
                this.currentPage(this.currentPage() - 1);
                this.loadFeedbacks();
            }
        },

        //Ajax GET request to the load controller
        loadFeedbacks: function () {
            $.ajax({
                url: this.loadUrl, 
                type: 'GET',
                data: { 
                    product_id: this.productId,
                    page: this.currentPage() 
                },
                success: (response) => {
                    if (response.success && response.feedbacks) {
                        this.feedbackList(response.feedbacks);
                        this.totalPages(response.total_pages);
                        this.currentPage(response.current_page);
                    }
                },
                error: () => {
                    console.error('Could not load feedbacks.');
                }
            });
        }
    });
});