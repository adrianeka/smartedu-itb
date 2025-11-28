<!-- Fixed navbar -->
{% if _u.logged == 1 and not user_in_anon_survey %}
    <script>
        $(function () {
            $.get('{{ _p.web_main }}inc/ajax/message.ajax.php?a=get_count_message', function(data) {
                var countNotifications = (data.ms_friends + data.ms_groups + data.ms_inbox);
                if (countNotifications === 0 || isNaN(countNotifications)) {
                    $("#count_message_li").addClass('hidden');
                } else {
                    $("#count_message_li").removeClass('hidden');
                    $("#count_message").append(countNotifications);
                }
            });
        });
    </script>
{% endif %}
<nav class="navbar navbar-default">
    <div class="container">
        <div class="navbar-header">
            <button type="button" class="pull-right  navbar-toggle collapsed" data-toggle="collapse" data-target="#navbar" aria-expanded="false" aria-controls="navbar">
                <span class="sr-only">Toggle navigation</span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
            </button>

            <a class="navbar-brand" href="{{ _p.web }}"> <em class="fa fa-home"></em> </a>
        </div>

        <div id="navbar" class="collapse navbar-collapse">
            <ul class="nav navbar-nav">
                {% for item in menu %}
                    {% set show_item = true %}
                    {% if user_in_anon_survey and item.key != 'homepage' %}
                        {% set show_item = false %}
                    {% endif %}

                    {% if show_item %}
                        {% if item.items %}
                            <li class="dropdown {{ item.key }} {{ item.current }}">
                                <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button"
                                   aria-haspopup="true" aria-expanded="false">
                                    {{ item.title }}
                                    <span class="caret"></span>
                                </a>
                                <ul class="dropdown-menu">
                                    {% for subitem in item.items %}
                                        <li>
                                            <a href="{{ subitem.url }}" class="{{ subitem.key }}">
                                                {{ subitem.title }}
                                                {% if subitem.items|length > 0 %}
                                                    <span class="caret"></span>
                                                {% endif %}
                                            </a>

                                            {% if subitem.items|length > 0 %}
                                                <ul class="dropdown-menu">
                                                    {% for subsubitem in subitem.items %}
                                                        <li>
                                                            <a href="{{ subsubitem.url }}" class="{{ subsubitem.key }}">
                                                                {{ subsubitem.title }}
                                                            </a>
                                                        </li>
                                                    {% endfor %}
                                                </ul>
                                            {% endif %}
                                        </li>
                                    {% endfor %}
                                </ul>
                            </li>
                        {% else %}
                            <li class="{{ item.key }} {{ item.current }}">
                                <a href="{{ item.url }}" {{ item.target ? 'target="' ~ item.target ~ '"' : '' }} title="{{ item.title }}">
                                    {{ item.title }}
                                </a>
                            </li>
                        {% endif %}
                    {% endif %}
                {% endfor %}
            </ul>
            {% if _u.logged == 1 and not user_in_anon_survey %}
                <style>
                    @media (min-width: 768px) {
                        .user-menu-desktop {
                            float: right !important;
                        }
                    }
                    @media (max-width: 767px) {
                        .user-menu-mobile {
                            float: none !important;
                        }
                    }
                </style>
                <ul class="nav navbar-nav navbar-right user-menu-desktop user-menu-mobile">
                    <li class="navbar-text" style="margin-left: 10px; margin-right: 10px; color: #fff; margin-top: 10px; display: flex; align-items: center;">
                        <img class="img-circle" src="{{ _u.avatar_medium }}" alt="{{ _u.complete_name }}" style="width:32px; height:32px; object-fit:cover; margin-right:8px;"/>
                        {{ _u.complete_name }}
                    </li>
                    <li>
                        <a id="logout_button" title="{{ "Logout"|get_lang }}" href="{{ logout_link }}">
                            <em class="fa fa-sign-out"></em> {{ "Logout"|get_lang }}
                        </a>
                    </li>
                </ul>
            {% endif %}
        </div><!--/.nav-collapse -->
    </div>
</nav>