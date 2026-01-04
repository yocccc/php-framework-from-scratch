document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('update-part-form');

    form.addEventListener('submit', function (event) {
        // デフォルトのフォーム送信を防止
        event.preventDefault();

        const formData = new FormData(form);

        fetch('/form/update/part', {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    console.log(data.message);

                    if (!formData.has('id')) {
                        alert('Part created successful!');
                        if (data.id === undefined) form.reset();
                        else window.location = '/parts?id=' + data.id;
                    } else {
                        alert('Update successful!');
                    }
                } else if (data.status === 'error') {
                    console.error(data.message);
                    alert('Update failed: ' + data.message);
                }
            })
            .catch((error) => {
                // ネットワークエラーかJSONの解析エラー
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
    });
});
