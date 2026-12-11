/* =========================================================
   Day 25 - small quiz with best-score persistence
   Demo questions about this course — not a real exam.
   ========================================================= */

(function () {
  'use strict';

  const BEST_KEY = 'day25.quizBest';

  // ---------- question data (dummy course trivia) ----------
  const questions = [
    {
      q: 'Which tag creates the largest heading in HTML?',
      answers: ['<h1>', '<h6>', '<head>', '<title>'],
      correct: 0
    },
    {
      q: 'What does CSS stand for?',
      answers: [
        'Computer Style Sheets',
        'Cascading Style Sheets',
        'Creative Style System',
        'Coded Styling Syntax'
      ],
      correct: 1
    },
    {
      q: 'Which Bootstrap class makes a 12-column grid row?',
      answers: ['row', 'grid', 'columns', 'flex'],
      correct: 0
    },
    {
      q: 'Which method transforms every array item into a new value?',
      answers: ['filter()', 'forEach()', 'map()', 'pop()'],
      correct: 2
    },
    {
      q: 'How do you store an object in localStorage?',
      answers: [
        'localStorage.setObject()',
        'JSON.stringify() then setItem()',
        'It stores objects natively',
        'document.cookie only'
      ],
      correct: 1
    }
  ];

  // ---------- elements ----------
  const form = document.getElementById('quiz-form');
  const container = document.getElementById('quiz-questions');
  const result = document.getElementById('quiz-result');
  const bestScoreEl = document.getElementById('best-score');
  const restartBtn = document.getElementById('quiz-restart');

  // ---------- helpers ----------
  function loadBest() {
    try {
      return localStorage.getItem(BEST_KEY);
    } catch (error) {
      return null;
    }
  }

  function saveBest(score) {
    try {
      localStorage.setItem(BEST_KEY, String(score));
    } catch (error) {
      console.warn('Could not save best score:', error);
    }
  }

  // ---------- render questions once ----------
  function renderQuestions() {
    container.replaceChildren();

    questions.forEach(function (item, index) {
      const fieldset = document.createElement('fieldset');
      fieldset.dataset.index = String(index);

      const legend = document.createElement('legend');
      legend.textContent = `${index + 1}. ${item.q}`;
      fieldset.append(legend);

      item.answers.forEach(function (answerText, answerIndex) {
        const label = document.createElement('label');
        label.className = 'answer';

        const radio = document.createElement('input');
        radio.type = 'radio';
        radio.name = `q${index}`;
        radio.value = String(answerIndex);
        radio.required = index === 0; // first question gates the submit

        label.append(radio, document.createTextNode(' ' + answerText));
        fieldset.append(label);
      });

      container.append(fieldset);
    });
  }

  // ---------- grading (pure logic, then render the truth) ----------
  function grade() {
    let score = 0;

    questions.forEach(function (item, index) {
      const selected = container.querySelector(`input[name="q${index}"]:checked`);
      const fieldset = container.querySelector(`fieldset[data-index="${index}"]`);
      const labels = fieldset.querySelectorAll('.answer');

      labels.forEach((label) => label.classList.remove('correct', 'wrong'));

      if (!selected) {
        return; // unanswered — left unmarked, counts as wrong
      }

      const chosen = Number(selected.value);
      if (chosen === item.correct) {
        score++;
        labels[chosen].classList.add('correct');
      } else {
        labels[chosen].classList.add('wrong');
        labels[item.correct].classList.add('correct'); // show the right one
      }
    });

    return score;
  }

  function renderResult(score) {
    const previousBest = Number(loadBest() || 0);
    const isRecord = score > previousBest;

    if (isRecord) {
      saveBest(score);
    }

    const best = isRecord ? score : previousBest;
    bestScoreEl.textContent = best + ' / ' + questions.length;

    const passed = score >= Math.ceil(questions.length * 0.6);
    result.textContent = '';
    result.append(
      document.createTextNode(
        `You scored ${score} / ${questions.length} ${passed ? '— well done! 🎉' : '— keep practising 💪'}`
      )
    );

    const detail = document.createElement('span');
    detail.className = 'detail';
    detail.textContent = isRecord
      ? 'That is your new best score (saved to localStorage).'
      : `Best so far: ${best} / ${questions.length}.`;
    result.append(detail);
  }

  // ---------- events ----------
  form.addEventListener('submit', function (event) {
    event.preventDefault();
    renderResult(grade());
    document.getElementById('quiz-result').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  });

  restartBtn.addEventListener('click', function () {
    form.reset();                 // clear radio choices
    result.textContent = '';      // clear previous result
    renderQuestions();            // rebuild so required attributes come back
    container.querySelector('input').focus();
  });

  // ---------- init ----------
  renderQuestions();
  const best = loadBest();
  bestScoreEl.textContent = best === null ? '—' : `${best} / ${questions.length}`;
})();
