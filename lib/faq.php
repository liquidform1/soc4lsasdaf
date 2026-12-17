<?php
/** Questions and answers: [topic => [id => [question, answer]]]. Edit the text here; it shows on Help and the home page. */
function faq(): array {
    return [
        'Ordering' => [
            'password'  => ['Do you need my social media password?', 'No. An order only needs the public link or username. Never give your password to anyone who offers to grow your account.'],
            'check'     => ['What do I need to check before ordering?', 'Your profile or post must be public and stay public until the order finishes. Don\'t change your username while an order is running, and don\'t place a second order for the same link until the first one is done.'],
            'link'      => ['Which link should I use?', 'Use the link to the post or video for likes, views and comments. Use the link to the profile, channel or page for followers, subscribers and members. If a service description says something different, follow the description.'],
            'quantity'  => ['Why is there a minimum and a maximum?', 'Each service can only deliver amounts within its own range. If you need more than the maximum, wait until the first order is completed and place another one.'],
            'again'     => ['Can I order the same service twice?', 'Yes, once every ' . wait_text(ORDER_COOLDOWN) . '. You can order other services in the meantime. For the same link, wait until the first order is finished.'],
            'comments'  => ['How do custom comments work?', 'Write one comment per line. The number of lines is the quantity, and the price updates as you type.'],
            'wrong'     => ['I used the wrong link. Can I change it?', 'A placed order can\'t be edited. Open a support ticket straight away with the order number. Once delivery has started it may be too late to stop it.'],
        ],
        'Delivery' => [
            'time'      => ['How long does an order take?', 'It depends on the service and the quantity. Check the service description before ordering, then follow the status in My orders.'],
            'partial'   => ['What happens if an order isn\'t fully delivered?', 'If an order is canceled, the full charge goes back to your balance. If it is only partly delivered, you get back the part that wasn\'t.'],
            'refill'    => ['What does “Refill available” mean?', 'Counts can drop after delivery. Services marked “Refill available” can be topped up again if that happens, within the terms in the service name or description. Open a support ticket with the order number to ask for a refill.'],
            'start'     => ['What is the start count?', 'It is the number your post or profile had when the order began. It helps to show what has been delivered since.'],
        ],
        'Payments and balance' => [
            'funds'     => ['How do I add funds?', 'Open Add funds, choose Bitcoin, Ethereum or Solana and enter an amount. You get an address to pay to, and your balance goes up automatically once the payment is confirmed. Other ways to pay are listed on the same page if there are any.'],
            'crypto'    => ['What should I know before paying with crypto?', 'Send only the coin you chose, on its own network, and don\'t send much less than the amount shown. Your balance gets the dollar value of what arrives. Crypto payments can\'t be reversed.'],
            'missing'   => ['I paid with crypto but my balance hasn\'t changed.', 'The network has to confirm the payment first, which can take a while when it is busy. Open the deposit on the Add funds page and press Refresh status. If your wallet shows the payment as completed and nothing changes after a few hours, open a support ticket with the deposit number.'],
            'price'     => ['How is the price worked out?', 'Prices are listed per 1,000. An order for 500 costs half the listed price, and an order for 2,000 costs twice as much. The total is always shown before you order.'],
            'history'   => ['Where can I see my payments?', 'Add funds lists every payment, charge and refund on your account.'],
        ],
        'Account and safety' => [
            'risk'      => ['Are there any risks for my account?', 'Yes. Most social networks don\'t allow paid engagement in their rules, and they can remove it or restrict an account that uses it. Read the rules of the network you use before you order.'],
            'signin'    => ['How do I sign in?', 'Use your Google account. There is no separate password for this site, and we never see your Google password. Use the same Google account each time, because your balance and orders belong to it.'],
            'delete'    => ['Can you delete my account?', 'Yes. Open a support ticket from the account you want deleted. Use or sort out any remaining balance first.'],
        ],
    ];
}

function faq_item(array $qa): string {
    return '<details><summary>' . e($qa[0]) . '</summary><p>' . e($qa[1]) . '</p></details>';
}
