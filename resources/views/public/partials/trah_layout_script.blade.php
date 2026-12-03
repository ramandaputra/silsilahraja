<script>
    const COMPACT_SIBLING_GAP = 20;
    const COMPACT_BRANCH_GAP = 36;
    const COMPACT_SINGLE_GAP = 22;

    function resetCompactTree(tree) {
        tree.classList.remove('trah-compact-active');
        tree.style.width = '';
        tree.style.height = '';

        const oldSvg = tree.querySelector('.trah-lines-svg');
        if (oldSvg) oldSvg.remove();

        tree.querySelectorAll('.trah-node-wrapper > .trah-person-box, .trah-leaf-stack').forEach((el) => {
            el.style.left = '';
            el.style.top = '';
        });
    }

    function buildTreeModel(wrapperEl, depth = 0) {
        const boxEl = Array.from(wrapperEl.children).find((el) => el.classList.contains('trah-person-box'));
        if (!boxEl) return null;

        const node = {
            el: boxEl,
            w: Math.ceil(boxEl.getBoundingClientRect().width || boxEl.offsetWidth),
            h: Math.ceil(boxEl.getBoundingClientRect().height || boxEl.offsetHeight),
            depth,
            children: [],
            relX: 0,
            centerX: 0,
            x: 0,
            y: 0,
        };

        const directChildWrapper = Array.from(wrapperEl.children).find((el) => el.classList.contains('trah-node-wrapper'));
        const directLeafStack = Array.from(wrapperEl.children).find((el) => el.classList.contains('trah-leaf-stack'));
        const branchContainer = Array.from(wrapperEl.children).find((el) => el.classList.contains('trah-branch-horizontal-container'));

        if (directChildWrapper) {
            const child = buildTreeModel(directChildWrapper, depth + 1);
            if (child) node.children.push(child);
        } else if (directLeafStack) {
            node.children.push({
                el: directLeafStack,
                w: Math.ceil(directLeafStack.getBoundingClientRect().width || directLeafStack.offsetWidth),
                h: Math.ceil(directLeafStack.getBoundingClientRect().height || directLeafStack.offsetHeight),
                depth: depth + 1,
                children: [],
                relX: 0,
                centerX: 0,
                x: 0,
                y: 0,
            });
        } else if (branchContainer) {
            const branchList = branchContainer.querySelector(':scope > ul.trah-branch-horizontal');
            if (branchList) {
                const items = Array.from(branchList.children).filter((el) => el.classList.contains('trah-node-horizontal'));
                for (const item of items) {
                    const childWrapper = Array.from(item.children).find((el) => el.classList.contains('trah-node-wrapper'));
                    if (childWrapper) {
                        const child = buildTreeModel(childWrapper, depth + 1);
                        if (child) node.children.push(child);
                    }
                }
            }
        }

        return node;
    }

    function assignLocalY(node, y, gaps) {
        node.y = y;
        if (node.children.length === 1) {
            assignLocalY(node.children[0], node.y + node.h + gaps.singleGap, gaps);
        } else if (node.children.length > 1) {
            const childY = node.y + node.h + gaps.branchGap;
            for (const c of node.children) {
                assignLocalY(c, childY, gaps);
            }
        }
    }

    function packSubtree2D(node, gaps) {
        const selfRect = {
            y1: node.y,
            y2: node.y + node.h,
            left: -node.w / 2,
            right: node.w / 2,
            isBox: true,
        };

        if (node.children.length === 0) {
            return [selfRect];
        }

        if (node.children.length === 1) {
            const child = node.children[0];
            child.relX = 0;
            const childRects = packSubtree2D(child, gaps);
            const stemRect = {
                y1: node.y + node.h,
                y2: child.y,
                left: -6,
                right: 6,
                isBox: false,
            };
            return [selfRect, stemRect, ...childRects];
        }

        const placed = [];
        const mergedRects = [];

        node.children.forEach((child, index) => {
            const rawChildRects = packSubtree2D(child, gaps);

            if (index === 0) {
                child.relX = 0;
                const cloned = rawChildRects.map((r) => ({ ...r }));
                placed.push({ node: child, rects: cloned });
                mergedRects.push(...cloned);
                return;
            }

            let shift = -Infinity;
            for (const rA of mergedRects) {
                for (const rB of rawChildRects) {
                    if (rA.y1 < rB.y2 + 6 && rB.y1 < rA.y2 + 6) {
                        const minGap = (rA.isBox && rB.isBox) ? gaps.siblingGap : Math.min(12, gaps.siblingGap);
                        const candidate = rA.right + minGap - rB.left;
                        if (candidate > shift) shift = candidate;
                    }
                }
            }

            if (!Number.isFinite(shift)) {
                const prev = placed[index - 1].node;
                shift = prev.relX + prev.w / 2 + gaps.siblingGap + child.w / 2;
            }

            child.relX = shift;

            // Ratakan jarak saudara daun di baris yang sama jika terdorong cabang bertingkat
            const prevNode = placed[index - 1].node;
            const topGap = (child.relX - child.w / 2) - (prevNode.relX + prevNode.w / 2);
            if (topGap > gaps.siblingGap + 0.5) {
                let anchor = index - 1;
                while (anchor > 0 && placed[anchor].node.children.length === 0) {
                    anchor--;
                }
                const steps = index - anchor;
                if (steps > 1) {
                    const extra = topGap - gaps.siblingGap;
                    for (let s = 1; s < steps; s++) {
                        const midItem = placed[anchor + s];
                        if (midItem.node.children.length === 0) {
                            const delta = (extra * s) / steps;
                            midItem.node.relX += delta;
                            for (const r of midItem.rects) {
                                r.left += delta;
                                r.right += delta;
                            }
                        }
                    }
                }
            }

            const shiftedRects = rawChildRects.map((r) => ({
                ...r,
                left: r.left + shift,
                right: r.right + shift,
            }));
            placed.push({ node: child, rects: shiftedRects });
            mergedRects.push(...shiftedRects);
        });

        const firstRelX = placed[0].node.relX;
        const lastRelX = placed[placed.length - 1].node.relX;
        const mid = (firstRelX + lastRelX) / 2;

        for (const p of placed) {
            p.node.relX -= mid;
        }
        for (const r of mergedRects) {
            r.left -= mid;
            r.right -= mid;
        }

        const barY = node.y + node.h + (gaps.branchGap / 2);
        const connectorRects = [
            { y1: node.y + node.h, y2: barY, left: -6, right: 6, isBox: false },
            { y1: barY - 4, y2: barY + 4, left: firstRelX - mid, right: lastRelX - mid, isBox: false },
            ...placed.map((p) => ({
                y1: barY,
                y2: p.node.y,
                left: p.node.relX - 6,
                right: p.node.relX + 6,
                isBox: false,
            })),
        ];

        return [selfRect, ...connectorRects, ...mergedRects];
    }

    function flattenTreeNodes(node, centerX, list) {
        node.centerX = centerX;
        list.push(node);
        for (const child of node.children) {
            flattenTreeNodes(child, centerX + child.relX, list);
        }
    }

    function createSvgLine(x1, y1, x2, y2) {
        const line = document.createElementNS('http://www.w3.org/2000/svg', 'line');
        line.setAttribute('x1', x1.toFixed(2));
        line.setAttribute('y1', y1.toFixed(2));
        line.setAttribute('x2', x2.toFixed(2));
        line.setAttribute('y2', y2.toFixed(2));
        line.setAttribute('stroke-linecap', 'square');
        line.setAttribute('class', 'trah-svg-line');
        return line;
    }

    function layoutCompactTreeOnElement(tree, gapOptions = null) {
        if (!tree) return;

        const gaps = {
            siblingGap: gapOptions?.siblingGap ?? COMPACT_SIBLING_GAP,
            branchGap: gapOptions?.branchGap ?? COMPACT_BRANCH_GAP,
            singleGap: gapOptions?.singleGap ?? COMPACT_SINGLE_GAP,
        };

        const savedZoom = tree.style.zoom;
        const savedTransform = tree.style.transform;
        tree.style.zoom = '';
        tree.style.transform = '';

        resetCompactTree(tree);

        const rootWrapper = Array.from(tree.children).find((el) => el.classList.contains('trah-node-wrapper'));
        if (!rootWrapper) return;

        const rootModel = buildTreeModel(rootWrapper, 0);
        if (!rootModel) return;

        assignLocalY(rootModel, 0, gaps);
        packSubtree2D(rootModel, gaps);

        const allNodes = [];
        flattenTreeNodes(rootModel, 0, allNodes);

        let minLeft = Infinity;
        let maxRight = -Infinity;
        let maxBottom = 0;
        for (const n of allNodes) {
            minLeft = Math.min(minLeft, n.centerX - n.w / 2);
            maxRight = Math.max(maxRight, n.centerX + n.w / 2);
            maxBottom = Math.max(maxBottom, n.y + n.h);
        }

        const padX = 8;
        const shiftX = -minLeft + padX;
        const totalWidth = Math.ceil(maxRight - minLeft + padX * 2);
        const totalHeight = Math.ceil(maxBottom + 4);

        tree.classList.add('trah-compact-active');
        tree.style.width = totalWidth + 'px';
        tree.style.height = totalHeight + 'px';

        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('class', 'trah-lines-svg');
        svg.setAttribute('width', String(totalWidth));
        svg.setAttribute('height', String(totalHeight));
        svg.setAttribute('viewBox', `0 0 ${totalWidth} ${totalHeight}`);

        for (const n of allNodes) {
            const absCenter = n.centerX + shiftX;
            n.x = absCenter - n.w / 2;
            n.el.style.left = n.x.toFixed(2) + 'px';
            n.el.style.top = n.y.toFixed(2) + 'px';
        }

        for (const n of allNodes) {
            if (n.children.length === 0) continue;

            const px = n.centerX + shiftX;
            const pyBottom = n.y + n.h;

            if (n.children.length === 1) {
                const c = n.children[0];
                svg.appendChild(createSvgLine(px, pyBottom, c.centerX + shiftX, c.y));
            } else {
                const barY = n.y + n.h + (gaps.branchGap / 2);
                const firstX = n.children[0].centerX + shiftX;
                const lastX = n.children[n.children.length - 1].centerX + shiftX;

                svg.appendChild(createSvgLine(px, pyBottom, px, barY));
                svg.appendChild(createSvgLine(firstX, barY, lastX, barY));

                for (const c of n.children) {
                    svg.appendChild(createSvgLine(c.centerX + shiftX, barY, c.centerX + shiftX, c.y));
                }
            }
        }

        tree.prepend(svg);

        tree.style.zoom = savedZoom;
        tree.style.transform = savedTransform;
    }

    function fitTreeContainerSync(tree, container, setZoomFn, resetFn) {
        if (!tree || !container) return;

        setZoomFn(1);
        const treeWidth = tree.scrollWidth || tree.offsetWidth;
        const containerWidth = container.clientWidth - 24;

        if (treeWidth > containerWidth && containerWidth > 120) {
            const fitScale = Math.max(0.10, Math.min(1.0, Math.floor((containerWidth / treeWidth) * 100) / 100));
            setZoomFn(fitScale);
            container.scrollLeft = 0;
        } else {
            resetFn();
        }
    }
</script>
