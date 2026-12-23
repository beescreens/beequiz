import './echo';
import quizSession from './quiz-session';

const registerAlpineComponents = () => {
    window.Alpine.data('quizSession', quizSession);
};

if (window.Alpine) {
    registerAlpineComponents();
} else {
    document.addEventListener('alpine:init', registerAlpineComponents, {
        once: true,
    });
}
