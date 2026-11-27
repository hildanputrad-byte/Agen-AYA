document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', e => {
        if (!confirm(el.dataset.confirm)) {
            e.preventDefault();
        }
    });
});

.navbar {
    position: sticky;
    top: 0;
    z-index: 100;
    background: #fff;
}

.navbar,
.navbar * {
    box-sizing: border-box;
}

.nav-inner {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.nav-menu {
    display: flex;
    flex: 1;
    min-width: 0;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
}

.nav-menu .nav-links {
    display: flex;
    flex: 1;
    min-width: 0;
    align-items: center;
    justify-content: center;
    gap: 22px;
}

.nav-menu .nav-actions {
    display: flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: flex-end;
    gap: 12px;
}

.menu-toggle {
    display: none;
}

@media (max-width: 900px) {

    .nav-inner {
        min-height: 68px;
        gap: 12px;
    }

    .brand {
        display: flex;
        flex: 0 1 auto;
        min-width: 0;
        max-width: calc(100% - 54px);
        align-items: center;
    }
    .brand-logo {
        display: block;
        width: 52px !important;
        height: 52px !important;
        max-width: 52px !important;
        max-height: 52px !important;
        object-fit: contain;
    }
    .nav-menu {
        display: none;
    }
    .menu-toggle {
        display: grid;
        flex: 0 0 44px;
        width: 44px;
        height: 44px;
        margin-left: auto;
        padding: 0;
        place-items: center;
        border: 1px solid var(--line);
        border-radius: 12px;
        background: var(--green-soft);
        color: var(--green-dark);
        font-size: 25px;
        line-height: 1;
        cursor: pointer;
    }
    .nav-open .nav-menu {
        display: flex;
        position: absolute;
        top: calc(100% + 1px);
        left: 0;
        right: 0;
        width: auto;
        max-width: none;
        min-width: 0;
        flex-direction: column;
        align-items: stretch;
        justify-content: flex-start;
        gap: 0;
        margin: 0;
        padding: 8px 16px 16px;
        background: #fff;
        border: 1px solid var(--line);
        border-top: 0;
        border-radius: 0 0 14px 14px;
        box-shadow: 0 12px 24px rgba(19, 61, 35, .12);
        transform: none;
        z-index: 101;
    }
    .nav-open .nav-menu .nav-links {
        display: flex;
        position: static;
        width: 100%;
        min-width: 0;
        flex: none;
        flex-direction: column;
        align-items: stretch;
        justify-content: flex-start;
        gap: 0;
        margin: 0;
        padding: 0;
        background: transparent;
        border: 0;
        box-shadow: none;
        transform: none;
    }
    .nav-open .nav-menu .nav-links a {
        display: flex;
        width: 100%;
        min-height: 48px;
        align-items: center;
        padding: 11px 2px;
        border-bottom: 1px solid var(--line);
        color: var(--ink);
        font-size: 16px;
        line-height: 1.4;
        white-space: normal;
    }
    .nav-open .nav-menu .nav-links a:last-child {
        border-bottom: 0;
    }
    .nav-open .nav-menu .nav-actions {
        display: flex;
        position: static;
        width: 100%;
        min-width: 0;
        flex: none;
        flex-direction: row;
        align-items: center;
        justify-content: flex-start;
        flex-wrap: wrap;
        gap: 12px;
        margin: 8px 0 0;
        padding: 14px 0 0;
        background: transparent;
        border: 0;
        border-top: 1px solid var(--line);
        box-shadow: none;
        transform: none;
    }
    .nav-open .nav-menu .cart-link {
        display: inline-flex;
        min-height: 42px;
        align-items: center;
        gap: 8px;
        padding: 6px 0;
        color: var(--ink);
        white-space: nowrap;
    }
    .nav-open .nav-menu .nav-actions .btn {
        display: inline-flex;
        min-height: 42px;
        align-items: center;
        justify-content: center;
        margin: 0;
        padding: 9px 18px;
        white-space: nowrap;
    }
}
@media (max-width: 560px) {

    .nav-inner {
        min-height: 64px;
        gap: 10px;
    }

    .brand-logo {
        width: 48px !important;
        height: 48px !important;
        max-width: 48px !important;
        max-height: 48px !important;
    }
    .menu-toggle {
        flex-basis: 42px;
        width: 42px;
        height: 42px;
        font-size: 23px;
    }
    .nav-open .nav-menu {
        padding: 8px 14px 14px;
    }
    .nav-open .nav-menu .nav-links a {
        min-height: 46px;
        font-size: 15px;
    }
}
@supports (-webkit-touch-callout: none) {
    @media (max-width: 900px) {
        .nav-open .nav-menu {
            -webkit-overflow-scrolling: touch;
        }
        .nav-open .nav-menu .nav-links,
        .nav-open .nav-menu .nav-actions {
            max-width: 100%;
        }
    }
}

function updateProofField(input) {

    const field = document.getElementById('proofField');

    const file = document.getElementById('payment_proof');

    const required = input &&
        input.dataset.requiresProof === '1';

    field.style.display = required ? 'block' : 'none';

    file.required = false;
}

// Jalankan saat halaman pertama dibuka.
updateProofField(
    document.querySelector(
        'input[name="payment_method"]:checked'
    )
);