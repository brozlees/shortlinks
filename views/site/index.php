<?php

?>

    <div class="site-index">
        <div class="jumbotron text-center bg-light p-5 mb-4 rounded">
            <h1 class="display-4">Сервис коротких ссылок</h1>
            <p class="lead">Введите длинную ссылку и получите короткую + QR код</p>
        </div>

        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-body">
                        <form id="linkForm">
                            <div class="input-group mb-3">
                                <input type="url"
                                       class="form-control form-control-lg"
                                       id="urlInput"
                                       placeholder="https://example.com/very-long-url"
                                       required>
                                <button class="btn btn-primary btn-lg" type="submit" id="submitBtn">
                                    OK
                                </button>
                            </div>
                            <div id="errorAlert" class="alert alert-danger d-none"></div>
                        </form>
                    </div>
                </div>

                <div id="resultContainer" class="card mt-4 d-none">
                    <div class="card-body text-center">
                        <h5 class="card-title">Ваша короткая ссылка:</h5>
                        <div class="input-group mb-3">
                            <input type="text" class="form-control" id="shortUrl" readonly>
                            <button class="btn btn-outline-secondary" type="button" id="copyBtn">
                                Копировать
                            </button>
                        </div>

                        <div class="qr-container mt-3">
                            <img id="qrImage" src="" alt="QR Code" class="img-fluid" style="max-width: 200px;">
                        </div>

                        <div class="mt-3">
                            <button class="btn btn-info" type="button" id="statsBtn">
                                Показать статистику
                            </button>
                        </div>

                        <div id="statsContainer" class="mt-4 d-none">
                            <h6>Статистика переходов:</h6>
                            <p>Всего кликов: <span id="clicksCount">0</span></p>
                            <div id="logsList"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php
$script = <<< JS
    let currentCode = '';
    
    // Функция для сброса интерфейса перед новой отправкой
    function resetUI() {
        // Скрываем результат и статистику
        $('#resultContainer').addClass('d-none');
        $('#statsContainer').addClass('d-none');
        
        // Скрываем ошибку
        $('#errorAlert').addClass('d-none').empty();
        
        // Очищаем поля результатов
        $('#shortUrl').val('');
        $('#qrImage').attr('src', '');
        
        // Сбрасываем статистику
        $('#clicksCount').text('0');
        $('#logsList').empty();
        
        // Сбрасываем текущий код
        currentCode = '';
    }
    
$('#linkForm').on('submit', function(e) {
    e.preventDefault();
    
    resetUI();
    
    const url = $('#urlInput').val();
    
    $('#submitBtn').prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Загрузка...');
    
    $.post('/site/create-short-link', {url: url})
        .done(function(response) {
            if (response.success) {
                $('#shortUrl').val(response.short_url);
                $('#qrImage').attr('src', response.qr_code);
                $('#resultContainer').removeClass('d-none');
                
                // Извлекаем код из URL с учетом нового формата
                // URL теперь: http://example.com/go/abc123
                const urlParts = response.short_url.split('/');
                currentCode = urlParts[urlParts.length - 1];
            } else {
                $('#errorAlert').text(response.message).removeClass('d-none');
            }
        })
        .fail(function() {
            $('#errorAlert').text('Произошла ошибка при обработке запроса').removeClass('d-none');
        })
        .always(function() {
            $('#submitBtn').prop('disabled', false).html('OK');
        });
});
    
    $('#copyBtn').on('click', function() {
        const shortUrl = $('#shortUrl');
        shortUrl.select();
        document.execCommand('copy');
        
        const btn = $(this);
        btn.text('Скопировано!');
        setTimeout(() => btn.text('Копировать'), 2000);
    });
    
    $('#statsBtn').on('click', function() {
        if (!currentCode) return;
        
        $.get('/site/stats', {code: currentCode})
            .done(function(response) {
                if (response.success) {
                    $('#clicksCount').text(response.clicks);
                    
                    let logsHtml = '<h6>Последние переходы:</h6><ul class="list-group">';
                    response.logs.slice(0, 5).forEach(function(log) {
                        logsHtml += '<li class="list-group-item">' + log.ip + ' - ' + log.date + '</li>';
                    });
                    logsHtml += '</ul>';
                    
                    $('#logsList').html(logsHtml);
                    $('#statsContainer').removeClass('d-none');
                }
            });
    });
JS;

$this->registerJs($script);
?>