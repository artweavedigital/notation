<?php /* JS — calcul en direct de la note globale */ ?>
(function(){
	const root = document.getElementById('rating');
	if(!root) return;
	const liveStars = document.getElementById('ratingLiveStars');
	const liveScore = document.getElementById('ratingLiveScore');
	const groups = root.querySelectorAll('[data-rating-group]');

	function update(){
		let sum = 0;
		let wsum = 0;
		groups.forEach(g=>{
			const w = parseFloat(g.getAttribute('data-weight') || '1') || 1;
			const checked = g.querySelector('input[type="radio"]:checked');
			if(!checked) return;
			const v = parseInt(checked.value, 10);
			if(!Number.isFinite(v) || v < 1 || v > 5) return;
			sum += v * w;
			wsum += w;
		});
		if(wsum <= 0){
			if(liveStars) liveStars.style.setProperty('--rating', 0);
			if(liveScore) liveScore.textContent = '—';
			return;
		}
		const avg = sum / wsum;
		if(liveStars) liveStars.style.setProperty('--rating', avg.toFixed(2));
		if(liveScore) liveScore.textContent = avg.toFixed(2).replace('.', ',');
	}

	root.addEventListener('change', (e)=>{
		if(e && e.target && e.target.matches && e.target.matches('input[type="radio"]')){
			update();
		}
	});
	update();
})();
