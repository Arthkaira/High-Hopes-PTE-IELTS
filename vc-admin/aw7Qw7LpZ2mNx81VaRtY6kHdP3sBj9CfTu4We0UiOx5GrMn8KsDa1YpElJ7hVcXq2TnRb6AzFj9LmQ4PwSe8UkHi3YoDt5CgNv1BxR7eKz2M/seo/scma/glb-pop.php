<div class="vcAmtsModal" id="globalSchemaModal">

    <div class="vcAmtsModalDialog is-wide">

        <div class="vcAmtsModalHead">

            <div>
                <p class="vcAmtsModalEyebrow">Global Schema</p>
                <h3 class="vcAmtsModalTitle">
                    Global Schema Manager
                </h3>
            </div>

            <button
                type="button"
                class="vcAmtsCloseBtn"
                onclick="closeGlobalSchemaModal()"
            >
                &times;
            </button>

        </div>

        <div class="vcAmtsModalBody">

            <div class="vcAmtsMiniCard">

                <h4 class="vcAmtsMiniTitle">
                    Global Schema Markup
                </h4>

                <textarea
                    id="globalSchemaMarkup"
                    class="vcAmtsCodeInput"
                    rows="20"
                ></textarea>

            </div>

        </div>

        <div class="vcAmtsModalFoot">

            <button
                type="button"
                class="vcAmtsBtn btn btn-danger"
                onclick="closeGlobalSchemaModal()"
            >
                Cancel
            </button>

            <button
                type="button"
                class="vcAmtsBtn btn btn-success"
                id="saveGlobalSchema"
            >
                Save Global Schema
            </button>

        </div>

    </div>

</div>