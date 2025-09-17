<div id="navigation" class="notification-panel">
    {{ help_content }}
    {{ bug_notification }}
</div>
{% block topbar %}
    {% include 'layout/topbar.tpl'|get_template %}
{% endblock %}

{% if header_extra_content is not null %}
    {{ header_extra_content }}
{% endif %}
<div class="container">
    <div class="row">
        {% if plugin_header_left_logo is not null %}
        <div class="col-xs-2 col-md-1">
            <div id="plugin_header_left_logo" class="">
                {{ plugin_header_left_logo }}
            </div>
        </div>
        {% endif %}
        <div class="col-xs-10 col-md-3">
            <div class="logo">
                {{ logo }}
            </div>
        </div>
        <div class="col-xs-12 col-md-8">
            <div class="row">
                <div class="col-sm-4">
                    {% if plugin_header_left is not null %}
                        <div id="plugin_header_left">
                            {{ plugin_header_left }}
                        </div>
                    {% endif %}
                </div>
                <div class="col-sm-3">
                    {% if plugin_header_center is not null %}
                        <div id="plugin_header_center">
                            {{ plugin_header_center }}
                        </div>
                    {% endif %}
                </div>
            </div>
        </div>
    </div>
</div>

{% block menu %}
{% include 'layout/menu.tpl'|get_template %}
{% endblock %}

{% include 'layout/course_navigation.tpl'|get_template %}
