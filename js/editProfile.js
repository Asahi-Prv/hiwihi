'use strict';

(function ($) {
    $(function () {
        const $editBtn = $('.js-editProfile');
        const $cancelEditBtn = $('.js-cancelEditProfile');
        const $hiddenEditor = $('.hiddenEditor');
        const $avatarImg = $('.userIcon .avatar');
        const $avatarInput = $('.avatarInput');
        const $userName = $('.userName');
        const $userBio = $('.userBio');

        if ($editBtn.length === 0) {
            return;
        }

        let isEditing = false;
        let isImgChanged = false;
        let isSaving = false;
        let prevImgSrc = $avatarImg.attr('src') || '';
        const initialButtonText = $editBtn.text();

        $cancelEditBtn.hide();

        function setEditingUI(editing) {
            isEditing = editing;
            if (editing) {
                $hiddenEditor.show();
                $hiddenEditor.prev('.editableText').hide();
                $editBtn.text('完了')
                    .removeClass('btnColor-bgWhite')
                    .addClass('btnColor-bghiwihi');
                $cancelEditBtn.show();
            } else {
                $hiddenEditor.hide();
                $hiddenEditor.prev('.editableText').show();
                $editBtn.text(initialButtonText)
                    .addClass('btnColor-bgWhite')
                    .removeClass('btnColor-bghiwihi');
                $cancelEditBtn.hide();
            }
        }

        $editBtn.on('click', function () {
            if (isSaving) {
                return;
            }
            if (!isEditing) {
                prevImgSrc = $avatarImg.attr('src') || '';
                $userName.children('.hiddenEditor').val($userName.children('.editableText').text());
                $userBio.children('.hiddenEditor').val($userBio.children('.editableText').text());
                setEditingUI(true);
                return;
            }

            const newName = ($userName.children('.hiddenEditor').val() || '').trim();
            const newBio = ($userBio.children('.hiddenEditor').val() || '').trim();
            const oldName = $userName.children('.editableText').text();
            const oldBio = $userBio.children('.editableText').text();
            const textChanged = oldName !== newName || oldBio !== newBio;

            if (Array.from(newName).length === 0 || Array.from(newName).length > 50) {
                window.showToast('ユーザー名は1〜50文字で入力してください。', 'error');
                return;
            }
            if (Array.from(newBio).length > 160) {
                window.showToast('bioは160文字以内で入力してください。', 'error');
                return;
            }

            const requests = [];
            if (textChanged) {
                requests.push($.ajax({
                    url: 'ajax/profileEdit',
                    type: 'POST',
                    data: {
                        userName: newName,
                        userBio: newBio
                    }
                }));
            }
            if (isImgChanged) {
                const formData = new FormData($('.avatarForm').get(0));
                requests.push($.ajax({
                    url: 'ajax/uploadImg',
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false
                }));
            }

            $editBtn.prop('disabled', true);
            isSaving = true;
            $.when.apply($, requests).done(function () {
                const responses = requests.length === 1
                    ? [arguments[0]]
                    : Array.from(arguments).map(function (result) { return result[0]; });

                if (responses.some(function (response) { return !response || !response.ok; })) {
                    return;
                }
                $userName.children('.editableText').text(newName);
                $userBio.children('.editableText').text(newBio);
                if (isImgChanged) {
                    const uploadResponse = responses.find(function (response) {
                        return response.data && response.data.url;
                    });
                    if (uploadResponse) {
                        $avatarImg.attr('src', uploadResponse.data.url + '?v=' + Date.now());
                    }
                }
                window.showToast('プロフィールを更新しました。');
                isImgChanged = false;
                setEditingUI(false);
            }).fail(function () {
                // 共通の ajaxError ハンドラがトーストを表示する
            }).always(function () {
                isSaving = false;
                $editBtn.prop('disabled', false);
            });
        });

        $avatarInput.on('change', function () {
            const file = this.files && this.files[0];
            if (!file) {
                return;
            }
            if (!/^image\/(jpeg|png|gif|webp)$/.test(file.type)) {
                window.showToast('JPEG / PNG / GIF / WebP のみ選択できます。', 'error');
                this.value = '';
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                window.showToast('画像サイズは5MB以下にしてください。', 'error');
                this.value = '';
                return;
            }
            isImgChanged = true;
            const reader = new FileReader();
            reader.onload = function (event) {
                $avatarImg.attr('src', event.target.result).show();
            };
            reader.readAsDataURL(file);
        });

        $cancelEditBtn.on('click', function () {
            $avatarImg.attr('src', prevImgSrc).show();
            $('.avatarForm')[0].reset();
            isImgChanged = false;
            setEditingUI(false);
        });
    });
})(jQuery);
