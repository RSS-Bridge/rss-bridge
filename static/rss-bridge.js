function rssbridge_list_search() {
    var search = document.getElementById('searchfield').value;

    var bridgeCards = document.querySelectorAll('section.bridge-card');
    for (var i = 0; i < bridgeCards.length; i++) {
        var bridgeName = bridgeCards[i].getAttribute('data-ref');
        var bridgeShortName = bridgeCards[i].getAttribute('data-short-name');
        var bridgeDescription = bridgeCards[i].querySelector('.description');
        var bridgeUrlElement = bridgeCards[i].getElementsByTagName('a')[0];
        var bridgeUrl = bridgeUrlElement.toString();

        bridgeCards[i].style.display = 'none';
        if (!bridgeName || !bridgeUrl) {
            continue;
        }
        var searchRegex = new RegExp(search, 'i');
        if (bridgeName.match(searchRegex)) {
            bridgeCards[i].style.display = 'block';
        }
        if (bridgeShortName.match(searchRegex)) {
            bridgeCards[i].style.display = 'block';
        }
        if (bridgeDescription.textContent.match(searchRegex)) {
            bridgeCards[i].style.display = 'block';
        }
        if (bridgeUrl.match(searchRegex)) {
            bridgeCards[i].style.display = 'block';
        }
    }
}

function rssbridge_toggle_bridge(){
    var fragment = window.location.hash.substr(1);
    var bridge = document.getElementById(fragment);

    if(bridge !== null) {
        bridge.getElementsByClassName('showmore-box')[0].checked = true;
    }
}

function rssbridge_use_placeholder_value(sender) {
    let inputId = sender.getAttribute('data-for');
    let inputElement = document.getElementById(inputId);
    inputElement.value = inputElement.getAttribute("placeholder");
}

var rssbridge_feed_finder = (function() {
    /*
     * Code for "Find feed by URL" feature
     */

    // Start the Feed search
    async function rssbridge_feed_search(event) {
        const input = document.getElementById('searchfield');
        let content = encodeURIComponent(input.value);
        if (content) {
            const findfeedresults = document.getElementById('findfeedresults');
            findfeedresults.innerHTML = 'Searching for matching feeds ...';
            let baseurl = window.location.protocol + window.location.pathname;
            let url = baseurl + '?action=findfeed&format=Html&url=' + content;
            const token = new URLSearchParams(window.location.search).get('token');
            if (token) {
                url += '&token=' + encodeURIComponent(token);
            }
            const response = await fetch(url);
            if (response.ok) {
                const data = await response.json();
                rss_bridge_feed_display_found_feed(data);
            } else {
                rss_bridge_feed_display_feed_search_fail();
            }
        } else {
            rss_bridge_feed_display_find_feed_empty();
        }
    }

    // Display the found feeds
    function rss_bridge_feed_display_found_feed(obj) {
        const findfeedresults = document.getElementById('findfeedresults');
        const content = document.createDocumentFragment();

        content.appendChild(document.createTextNode('Found Feed(s) :'));

        // Let's go through every feed found
        for (const element of obj) {
            const searchResult = document.createElement('div');
            searchResult.className = 'search-result';

            const iconContainer = document.createElement('div');
            iconContainer.className = 'icon';
            const icon = document.createElement('img');
            icon.src = element.bridgeMeta.icon;
            icon.width = 60;
            iconContainer.appendChild(icon);
            searchResult.appendChild(iconContainer);

            const feedContent = document.createElement('div');
            feedContent.className = 'content';

            const heading = document.createElement('h2');
            const feedLink = document.createElement('a');
            feedLink.href = element.url;
            feedLink.textContent = element.bridgeMeta.name;
            heading.appendChild(feedLink);
            feedContent.appendChild(heading);

            const description = document.createElement('p');
            const descriptionSpan = document.createElement('span');
            descriptionSpan.className = 'description';
            const descriptionLink = document.createElement('a');
            descriptionLink.href = element.url;
            descriptionLink.textContent = element.bridgeMeta.description;
            descriptionSpan.appendChild(descriptionLink);
            description.appendChild(descriptionSpan);
            feedContent.appendChild(description);

            const parameters = document.createElement('div');
            const parameterList = document.createElement('ul');
            for (const value of Object.values(element.bridgeData)) {
                const parameter = document.createElement('li');
                parameter.textContent = `${value.name} : ${value.value}`;
                parameterList.appendChild(parameter);
            }
            parameters.appendChild(parameterList);
            feedContent.appendChild(parameters);

            searchResult.appendChild(feedContent);
            content.appendChild(searchResult);
        }

        const alert = document.createElement('div');
        alert.className = 'alert alert-info';
        alert.setAttribute('role', 'alert');
        alert.textContent = 'This feed may be only one of the possible feeds. You may find more feeds using one of the bridges with different parameters, for example.';
        content.appendChild(alert);

        findfeedresults.replaceChildren(content);
    }

    // Display an error if no feed were found
    function rss_bridge_feed_display_feed_search_fail() {
        const findfeedresults = document.getElementById('findfeedresults');
        findfeedresults.innerHTML = 'No Feed found !<div class="alert alert-info" role="alert">Not every bridge supports feed detection. You can check below within the bridge parameters to create a feed.</div>';
    }

    // Empty the Found Feed section
    function rss_bridge_feed_display_find_feed_empty() {
        const findfeedresults = document.getElementById('findfeedresults');
        findfeedresults.innerHTML = '';
    }

    // Add Event to 'Detect Feed" button
    var rssbridge_feed_finder = function() {
        const button = document.getElementById('findfeed');
        button.addEventListener("click", rssbridge_feed_search);
        button.addEventListener("keyup", rssbridge_feed_search);
    };
    return rssbridge_feed_finder;
}());
