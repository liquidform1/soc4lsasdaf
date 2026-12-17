<?php
/** Questions and answers: [topic => [id => [question, answer]]]. Shown on Help and the home page. */
function faq(): array {
    return [
        'Ordering' => [
            'password'  => ['Do you need my password?', 'No, only the link or username. Don\'t give your password to anyone selling followers.'],
            'check'     => ['Anything I should check first?', 'Set your profile or post to public and leave it public until the order is done. Don\'t change your username while it\'s running.'],
            'link'      => ['Which link do I paste?', 'Post or video link for likes, views and comments. Profile, channel or page link for followers, subscribers and members. If the service description says otherwise, go with that.'],
            'quantity'  => ['Why is there a min and max?', 'Every service has its own limits. If you want more than the max, wait for the first order to finish and order again.'],
            'again'     => ['Can I order the same thing twice?', 'Yes, but you have to wait ' . wait_text(ORDER_COOLDOWN) . ' between orders of the same service. If it\'s for the same link, let the first one finish.'],
            'comments'  => ['How do custom comments work?', 'One comment per line. 20 lines = 20 comments.'],
            'wrong'     => ['I put in the wrong link', 'Orders can\'t be edited. Open a ticket with the order number as fast as you can. If it already started we might not be able to stop it.'],
        ],
        'Delivery' => [
            'time'      => ['How long does it take?', 'Depends on the service and how much you order. The description usually says. You can watch the status in My orders.'],
            'partial'   => ['What if I don\'t get everything?', 'You get the money back to your balance for whatever wasn\'t delivered. If the order is canceled you get all of it back.'],
            'refill'    => ['What is a refill?', 'Numbers can drop after an order. If the service says "Refill available" we can top it back up, as long as it\'s within the terms in the service name or description. Open a ticket with the order number.'],
            'start'     => ['What is the start count?', 'What your post or profile was at when the order started.'],
        ],
        'Payments' => [
            'funds'     => ['How do I add funds?', 'Go to Add funds, pick Bitcoin, Ethereum or Solana and type an amount. You\'ll get an address to send it to. Your balance updates by itself once the payment confirms. If there are other ways to pay, they\'re on the same page.'],
            'crypto'    => ['Crypto rules', 'Only send the coin you picked, on its own network, and don\'t send much less than it says. You get the dollar value of what arrives. Crypto can\'t be reversed, so check the address.'],
            'missing'   => ['I paid but my balance didn\'t change', 'It has to confirm first, and that can be slow when the network is busy. Open the deposit on the Add funds page and hit Refresh status. If it\'s been a few hours and your wallet says it went through, open a ticket with the deposit number.'],
            'price'     => ['How do prices work?', 'Prices are per 1,000, so 500 costs half of that. You see the total before you order.'],
            'history'   => ['Where are my past payments?', 'At the bottom of the Add funds page.'],
        ],
        'Your account' => [
            'risk'      => ['Can my account get in trouble?', 'It can. Most social networks don\'t allow bought engagement. They can remove it or restrict your account, so read their rules first.'],
            'signin'    => ['How do I sign in?', 'With Google. We never see your Google password. Use the same Google account every time or you won\'t find your balance and orders.'],
            'delete'    => ['Can you delete my account?', 'Yes, open a ticket from that account. Use up your balance first, or ask about it in the ticket.'],
        ],
    ];
}

function faq_item(array $qa): string {
    return '<details><summary>' . e($qa[0]) . '</summary><p>' . e($qa[1]) . '</p></details>';
}
